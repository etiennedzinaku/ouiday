<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Les fichiers générés pendant les tests (aperçus de liens, photos...)
        // ne doivent jamais atterrir dans le vrai dossier storage.
        Storage::fake('public');
    }
}
