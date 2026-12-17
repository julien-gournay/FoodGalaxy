<?php

namespace App\Catalog\Infrastructure;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/** Stocke les photos envoyées par les restaurateurs (public/img/uploads). */
final class PhotoStorage
{
    public function __construct(#[Autowire('%kernel.project_dir%/public/img/uploads')] private readonly string $uploadDir)
    {
    }

    /** @return string chemin relatif à /public/img/ */
    public function store(UploadedFile $photo): string
    {
        $name = bin2hex(random_bytes(10)) . '.' . $photo->guessExtension();
        $photo->move($this->uploadDir, $name);

        return 'uploads/' . $name;
    }
}
