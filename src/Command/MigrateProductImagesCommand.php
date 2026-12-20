<?php

namespace App\Command;

use App\Entity\Produit;
use App\Service\InvalidProductImageException;
use App\Service\ProductImageProcessor;
use App\Service\ProductImageStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\KernelInterface;

#[AsCommand(
    name: 'app:product-images:migrate',
    description: 'Move legacy product images into private storage and block direct Apache access.',
)]
final class MigrateProductImagesCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ProductImageProcessor $imageProcessor,
        private readonly ProductImageStorage $imageStorage,
        private readonly KernelInterface $kernel,
        private readonly Filesystem $filesystem,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'List legacy images without changing files or database rows.')
            ->addOption('confirm', null, InputOption::VALUE_NONE, 'Perform the migration and block direct Apache access.')
            ->addOption('backup-file', null, InputOption::VALUE_REQUIRED, 'New JSON file for the product image-column backup.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $dryRun = (bool) $input->getOption('dry-run');
        $confirmed = (bool) $input->getOption('confirm');
        $backupFile = $input->getOption('backup-file');

        if (!$dryRun && (!$confirmed || !is_string($backupFile) || $backupFile === '')) {
            $output->writeln('<error>For a write run, provide --confirm and a new --backup-file path. Use --dry-run to inspect first.</error>');

            return Command::FAILURE;
        }

        $products = $this->entityManager->getRepository(Produit::class)->findAll();
        $backupRows = [];
        foreach ($products as $product) {
            $backupRows[] = ['id' => $product->getId(), 'image' => $product->getImage()];
        }

        if (!$dryRun) {
            $this->writeBackup($backupFile, $backupRows);
            $output->writeln(sprintf('Saved %d product image references to %s', count($backupRows), $backupFile));
        }

        $migrated = 0;
        $skipped = 0;
        $failures = 0;

        foreach ($products as $product) {
            $storedImage = $product->getImage();
            if ($storedImage === 'default_image.png' || $storedImage === '/uploads/images/default_image.png') {
                ++$skipped;
                continue;
            }

            if ($this->imageStorage->getExistingPath($storedImage) !== null) {
                ++$skipped;
                continue;
            }

            $sourcePath = $this->resolveLegacySource($storedImage);
            if ($sourcePath === null) {
                $output->writeln(sprintf('<error>Product %d: unsupported or missing legacy image reference.</error>', $product->getId()));
                ++$failures;
                continue;
            }

            if ($dryRun) {
                $output->writeln(sprintf('Would migrate product %d from %s', $product->getId(), basename($sourcePath)));
                ++$migrated;
                continue;
            }

            try {
                $key = $this->imageProcessor->importLegacyFile($sourcePath);
            } catch (InvalidProductImageException $exception) {
                $output->writeln(sprintf('<error>Product %d: %s</error>', $product->getId(), $exception->getMessage()));
                ++$failures;
                continue;
            }

            $product->setImage($key);
            $this->entityManager->flush();
            $output->writeln(sprintf('Migrated product %d', $product->getId()));
            ++$migrated;
        }

        if ($dryRun) {
            $output->writeln(sprintf('Dry run: %d candidate(s), %d skipped, %d issue(s).', $migrated, $skipped, $failures));

            return $failures === 0 ? Command::SUCCESS : Command::FAILURE;
        }

        if ($failures > 0) {
            $output->writeln(sprintf(
                '<error>Migration incomplete: %d migrated, %d skipped, %d issue(s). Legacy files were retained and direct access was not changed.</error>',
                $migrated,
                $skipped,
                $failures,
            ));

            return Command::FAILURE;
        }

        $this->blockApacheAccess();
        $output->writeln(sprintf(
            'Migration complete: %d migrated, %d skipped. Apache direct access is denied by public/uploads/images/.htaccess.',
            $migrated,
            $skipped,
        ));
        $output->writeln('Nginx deployments must also apply the location rule documented in docs/product-images.md.');

        return Command::SUCCESS;
    }

    /**
     * @param list<array{id: int|null, image: string|null}> $rows
     */
    private function writeBackup(string $backupFile, array $rows): void
    {
        if (file_exists($backupFile)) {
            throw new \RuntimeException(sprintf('Backup file "%s" already exists; choose a new path.', $backupFile));
        }

        $backupDirectory = dirname($backupFile);
        if (!is_dir($backupDirectory)) {
            $this->filesystem->mkdir($backupDirectory, 0700);
            if (!is_dir($backupDirectory)) {
                throw new \RuntimeException(sprintf('Unable to create backup directory "%s".', $backupDirectory));
            }
        }

        $contents = json_encode(
            ['created_at' => (new \DateTimeImmutable())->format(DATE_ATOM), 'products' => $rows],
            JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR,
        );
        if (file_put_contents($backupFile, $contents, LOCK_EX) === false) {
            throw new \RuntimeException(sprintf('Unable to write backup file "%s".', $backupFile));
        }
    }

    private function resolveLegacySource(?string $storedImage): ?string
    {
        if ($storedImage === null || $storedImage === '') {
            return null;
        }

        $normalized = str_replace('\\', '/', $storedImage);
        if (preg_match('~\A(?:/?(?:public/)?uploads/images/)?([A-Za-z0-9][A-Za-z0-9._-]*)\z~D', $normalized, $matches) !== 1) {
            return null;
        }

        $imagesDirectory = $this->kernel->getProjectDir().DIRECTORY_SEPARATOR.'public'
            .DIRECTORY_SEPARATOR.'uploads'.DIRECTORY_SEPARATOR.'images';
        $realDirectory = realpath($imagesDirectory);
        $candidate = $imagesDirectory.DIRECTORY_SEPARATOR.$matches[1];
        if ($realDirectory === false || is_link($candidate)) {
            return null;
        }

        $realFile = realpath($candidate);
        if ($realFile === false || dirname($realFile) !== $realDirectory || !is_file($realFile)) {
            return null;
        }

        return $realFile;
    }

    private function blockApacheAccess(): void
    {
        $imagesDirectory = $this->kernel->getProjectDir().DIRECTORY_SEPARATOR.'public'
            .DIRECTORY_SEPARATOR.'uploads'.DIRECTORY_SEPARATOR.'images';
        if (!is_dir($imagesDirectory)) {
            $this->filesystem->mkdir($imagesDirectory, 0750);
            if (!is_dir($imagesDirectory)) {
                throw new \RuntimeException(sprintf('Unable to create legacy images directory "%s".', $imagesDirectory));
            }
        }

        $rules = "<IfModule mod_authz_core.c>\n"
            ."    Require all denied\n"
            ."</IfModule>\n"
            ."<IfModule !mod_authz_core.c>\n"
            ."    Order allow,deny\n"
            ."    Deny from all\n"
            ."</IfModule>\n";
        $path = $imagesDirectory.DIRECTORY_SEPARATOR.'.htaccess';
        if (file_put_contents($path, $rules, LOCK_EX) === false) {
            throw new \RuntimeException(sprintf('Unable to block direct access to "%s".', $imagesDirectory));
        }
    }
}
