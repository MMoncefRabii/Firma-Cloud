<?php

namespace App\Service;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpKernel\KernelInterface;

final class ArchivedAccountPurger
{
    public function __construct(
        private Connection $connection,
        private KernelInterface $kernel,
        private ProductImageStorage $productImageStorage,
    ) {
    }

    public function purge(int $userId, \DateTimeImmutable $cutoff): bool
    {
        $purged = $this->connection->transactional(function (Connection $connection) use ($userId, $cutoff): bool {
            $eligible = $connection->fetchOne(
                "SELECT id FROM `user` WHERE id = ? AND account_status = 'archived' AND archived_at <= ? FOR UPDATE",
                [$userId, $cutoff->format('Y-m-d H:i:s')]
            );

            if ($eligible === false) {
                return false;
            }

            $sharedOrderIds = $this->fetchIds(
                $connection,
                'SELECT DISTINCT c.id FROM commande c ' .
                'INNER JOIN commande_produit cp ON cp.id_commande_id = c.id ' .
                'INNER JOIN produit p ON p.id = cp.id_produit_id ' .
                'WHERE c.id_acheteur_id = ? AND p.id_vendeur_id <> ?',
                [$userId, $userId]
            );
            $sharedReservationIds = $this->fetchIds(
                $connection,
                'SELECT r.id FROM reservations r ' .
                'INNER JOIN equipements e ON e.id = r.equipement_id ' .
                'WHERE r.user_id = ? AND e.id_user_p_id <> ?',
                [$userId, $userId]
            );
            $sharedProductIds = $this->fetchIds(
                $connection,
                'SELECT DISTINCT p.id FROM produit p ' .
                'INNER JOIN commande_produit cp ON cp.id_produit_id = p.id ' .
                'INNER JOIN commande c ON c.id = cp.id_commande_id ' .
                'WHERE p.id_vendeur_id = ? AND (c.id_acheteur_id <> ? OR c.id IN (' .
                'SELECT c2.id FROM commande c2 ' .
                'INNER JOIN commande_produit cp2 ON cp2.id_commande_id = c2.id ' .
                'INNER JOIN produit p2 ON p2.id = cp2.id_produit_id ' .
                'WHERE c2.id_acheteur_id = ? AND p2.id_vendeur_id <> ?))',
                [$userId, $userId, $userId, $userId]
            );
            $sharedEquipmentIds = $this->fetchIds(
                $connection,
                'SELECT DISTINCT e.id FROM equipements e ' .
                'INNER JOIN reservations r ON r.equipement_id = e.id ' .
                'WHERE e.id_user_p_id = ? AND r.user_id <> ?',
                [$userId, $userId]
            );

            $tombstoneId = null;
            if ($sharedOrderIds !== [] || $sharedReservationIds !== [] || $sharedProductIds !== [] || $sharedEquipmentIds !== []) {
                $now = (new \DateTimeImmutable())->format('Y-m-d H:i:s');
                $connection->executeStatement(
                    'INSERT INTO `user` ' .
                    '(google_id, email, roles, password, is_verified, is_online, username, surname_user, ' .
                    'user_date_born, user_phone, user_address, account_status, archived_at, created_at, updated_at) ' .
                    'VALUES (NULL, ?, ?, NULL, 0, 0, ?, ?, NULL, NULL, NULL, ?, NULL, ?, ?)',
                    [
                        sprintf('deleted-%d-%s@example.invalid', $userId, bin2hex(random_bytes(6))),
                        '[]',
                        'Deleted',
                        'Account',
                        'deleted',
                        $now,
                        $now,
                    ]
                );
                $tombstoneId = (int) $connection->lastInsertId();

                $this->moveRecords($connection, 'commande', 'id_acheteur_id', $sharedOrderIds, $tombstoneId);
                $this->moveRecords($connection, 'reservations', 'user_id', $sharedReservationIds, $tombstoneId);
                $this->moveRecords($connection, 'produit', 'id_vendeur_id', $sharedProductIds, $tombstoneId);
                $this->moveRecords($connection, 'equipements', 'id_user_p_id', $sharedEquipmentIds, $tombstoneId);
            }

            $mediaPaths = array_merge(
                $this->fetchMediaPaths($connection, 'ressources', 'image', 'id_user_id', $userId),
                $this->fetchMediaPaths($connection, 'employes', 'image', 'id_user_id', $userId),
                $this->fetchMediaPaths($connection, 'produit', 'image', 'id_vendeur_id', $userId),
                $this->fetchMediaPaths($connection, 'equipements', 'image_path', 'id_user_p_id', $userId)
            );
            foreach (array_unique($mediaPaths) as $mediaPath) {
                $relativePath = $this->normalizeUploadPath($mediaPath);
                if ($relativePath !== null) {
                    $connection->executeStatement(
                        'INSERT IGNORE INTO archived_account_purge_file (relative_path) VALUES (?)',
                        [$relativePath]
                    );
                }
            }

            $connection->executeStatement(
                'DELETE n FROM notification n INNER JOIN reservations r ON r.id = n.reservation_id ' .
                'INNER JOIN equipements e ON e.id = r.equipement_id ' .
                'WHERE r.user_id = ? AND e.id_user_p_id = ?',
                [$userId, $userId]
            );
            $connection->delete('notification', ['user_id' => $userId]);
            $connection->delete('reset_password_request', ['user_id' => $userId]);
            $connection->delete('reservations', ['user_id' => $userId]);

            $connection->executeStatement(
                'DELETE cp FROM commande_produit cp ' .
                'INNER JOIN commande c ON c.id = cp.id_commande_id WHERE c.id_acheteur_id = ?',
                [$userId]
            );
            $connection->delete('commande', ['id_acheteur_id' => $userId]);

            $connection->executeStatement(
                'DELETE te FROM task_employe te ' .
                'INNER JOIN employes e ON e.id = te.employe_id ' .
                'INNER JOIN task t ON t.id = te.task_id ' .
                'INNER JOIN project p ON p.id = t.project_id ' .
                'WHERE e.id_user_id = ? AND p.user_id <> ?',
                [$userId, $userId]
            );
            $connection->executeStatement(
                'DELETE t FROM task t INNER JOIN project p ON p.id = t.project_id WHERE p.user_id = ?',
                [$userId]
            );
            $connection->delete('project', ['user_id' => $userId]);
            $connection->delete('employes', ['id_user_id' => $userId]);

            $connection->delete('infrastructures', ['id_user_id' => $userId]);

            $connection->executeStatement(
                'DELETE FROM operation WHERE id_revenu_id IN (' .
                'SELECT r.id FROM revenus r INNER JOIN productions p ON p.id = r.id_production_id ' .
                'INNER JOIN ressources rs ON rs.id = p.ressource_id WHERE rs.id_user_id = ?) ' .
                'OR id_depense_id IN (' .
                'SELECT d.id FROM depenses d INNER JOIN productions p ON p.id = d.id_production_id ' .
                'INNER JOIN ressources rs ON rs.id = p.ressource_id WHERE rs.id_user_id = ?)',
                [$userId, $userId]
            );
            $connection->executeStatement(
                'DELETE d FROM depenses d INNER JOIN productions p ON p.id = d.id_production_id ' .
                'INNER JOIN ressources rs ON rs.id = p.ressource_id WHERE rs.id_user_id = ?',
                [$userId]
            );
            $connection->executeStatement(
                'DELETE r FROM revenus r INNER JOIN productions p ON p.id = r.id_production_id ' .
                'INNER JOIN ressources rs ON rs.id = p.ressource_id WHERE rs.id_user_id = ?',
                [$userId]
            );
            $connection->executeStatement(
                'DELETE p FROM productions p INNER JOIN ressources rs ON rs.id = p.ressource_id ' .
                'WHERE rs.id_user_id = ?',
                [$userId]
            );
            $connection->delete('ressources', ['id_user_id' => $userId]);

            $connection->delete('produit', ['id_vendeur_id' => $userId]);
            $connection->delete('equipements', ['id_user_p_id' => $userId]);
            $connection->executeStatement('DELETE FROM `user` WHERE id = ?', [$userId]);

            return true;
        });

        if ($purged) {
            $this->cleanupPendingFiles();
        }

        return $purged;
    }

    public function cleanupPendingFiles(): void
    {
        $paths = $this->connection->fetchFirstColumn(
            'SELECT relative_path FROM archived_account_purge_file ORDER BY relative_path LIMIT 100'
        );

        foreach ($paths as $path) {
            if ($this->isStillReferenced((string) $path)) {
                $this->connection->delete('archived_account_purge_file', ['relative_path' => $path]);
                continue;
            }

            $file = $this->resolveUploadPath((string) $path);
            if ($file !== null && is_file($file) && !unlink($file)) {
                throw new \RuntimeException('Could not delete an archived account upload file.');
            }
            if (str_starts_with((string) $path, 'product-images/')) {
                $this->productImageStorage->remove(substr((string) $path, strlen('product-images/')));
            }

            $this->connection->delete('archived_account_purge_file', ['relative_path' => $path]);
        }
    }

    /**
     * @param list<mixed> $parameters
     * @return list<int>
     */
    private function fetchIds(Connection $connection, string $sql, array $parameters): array
    {
        return array_map('intval', $connection->fetchFirstColumn($sql, $parameters));
    }

    /**
     * @return list<string>
     */
    private function fetchMediaPaths(
        Connection $connection,
        string $table,
        string $column,
        string $ownerColumn,
        int $userId
    ): array {
        return array_values(array_filter(
            $connection->fetchFirstColumn(
                sprintf('SELECT %s FROM %s WHERE %s = ? AND %s IS NOT NULL', $column, $table, $ownerColumn, $column),
                [$userId]
            ),
            static fn (mixed $path): bool => is_string($path) && $path !== ''
        ));
    }

    private function normalizeUploadPath(string $storedPath): ?string
    {
        $path = str_replace('\\', '/', trim($storedPath));
        if ($path === '' || $path === '/uploads/images/default_image.png') {
            return null;
        }

        if (preg_match('/\A[a-f0-9]{32}\.png\z/D', $path) === 1) {
            return 'product-images/'.$path;
        }

        foreach (['/public/uploads/', 'public/uploads/', '/uploads/', 'uploads/'] as $prefix) {
            if (str_starts_with($path, $prefix)) {
                $path = substr($path, strlen($prefix));
                break;
            }
        }

        if ($path === 'images/default_image.png') {
            return null;
        }

        if (str_starts_with($path, '/') || in_array('..', explode('/', $path), true)) {
            throw new \RuntimeException('An archived account has an unsafe upload path.');
        }

        return $path;
    }

    private function isStillReferenced(string $relativePath): bool
    {
        if (str_starts_with($relativePath, 'product-images/')) {
            $key = substr($relativePath, strlen('product-images/'));
            if (!$this->productImageStorage->isValidKey($key)) {
                throw new \RuntimeException('An archived account has an unsafe private product image key.');
            }

            return (int) $this->connection->fetchOne(
                'SELECT COUNT(*) FROM produit WHERE image = ?',
                [$key],
            ) > 0;
        }

        $variants = [
            $relativePath,
            '/uploads/' . $relativePath,
            'uploads/' . $relativePath,
            '/public/uploads/' . $relativePath,
        ];
        $placeholders = '?, ?, ?, ?';

        if (str_starts_with($relativePath, 'images/')) {
            $sql = sprintf('SELECT COUNT(*) FROM produit WHERE image IN (%s)', $placeholders);
            return (int) $this->connection->fetchOne($sql, $variants) > 0;
        }

        if (str_starts_with($relativePath, 'equipements/')) {
            $sql = sprintf('SELECT COUNT(*) FROM equipements WHERE image_path IN (%s)', $placeholders);
            return (int) $this->connection->fetchOne($sql, $variants) > 0;
        }

        $sql = sprintf(
            'SELECT (SELECT COUNT(*) FROM ressources WHERE image IN (%1$s)) + ' .
            '(SELECT COUNT(*) FROM employes WHERE image IN (%1$s)) + ' .
            '(SELECT COUNT(*) FROM collaborateur WHERE image IN (%1$s))',
            $placeholders
        );

        return (int) $this->connection->fetchOne($sql, array_merge($variants, $variants, $variants)) > 0;
    }

    private function resolveUploadPath(string $relativePath): ?string
    {
        $uploadsDirectory = $this->kernel->getProjectDir() . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads';
        $realUploadsDirectory = realpath($uploadsDirectory);
        if ($realUploadsDirectory === false) {
            return null;
        }

        $candidate = $uploadsDirectory . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        if (is_link($candidate)) {
            throw new \RuntimeException('An archived account upload path must not be a symbolic link.');
        }

        $realFile = realpath($candidate);
        if ($realFile === false) {
            return null;
        }

        $prefix = rtrim($realUploadsDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (strncasecmp($realFile, $prefix, strlen($prefix)) !== 0) {
            throw new \RuntimeException('An archived account upload resolves outside the uploads directory.');
        }

        return $realFile;
    }

    /**
     * @param list<int> $ids
     */
    private function moveRecords(
        Connection $connection,
        string $table,
        string $foreignKey,
        array $ids,
        int $newUserId
    ): void {
        if ($ids === []) {
            return;
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $connection->executeStatement(
            sprintf('UPDATE %s SET %s = ? WHERE id IN (%s)', $table, $foreignKey, $placeholders),
            array_merge([$newUserId], $ids)
        );
    }
}
