<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\AuthService;
use App\Service\CsrfService;

final class ForumController extends AppController
{
    public function __construct(
        AuthService $authService,
        CsrfService $csrfService,
    ) {
        parent::__construct($authService, $csrfService);
    }

    public function index(): void
    {
        $this->render('forum', [
            'pageTitle' => 'VocabHub — Forum',
            'styles' => ['/css/forum.css'],
        ]);
    }
}
