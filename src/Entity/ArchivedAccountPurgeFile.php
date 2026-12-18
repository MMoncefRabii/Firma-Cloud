<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'archived_account_purge_file')]
class ArchivedAccountPurgeFile
{
    #[ORM\Id]
    #[ORM\Column(length: 255)]
    private string $relativePath;

    public function __construct(string $relativePath)
    {
        $this->relativePath = $relativePath;
    }

    public function getRelativePath(): string
    {
        return $this->relativePath;
    }
}
