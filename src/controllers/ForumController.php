<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\ForumThreadDTO;
use App\Exception\ValidationException;
use App\Model\ForumReply;
use App\Model\ForumThread;
use App\Model\User;
use App\Service\AuthService;
use App\Service\CsrfService;
use App\Service\ForumService;
use PDOException;

/**
 * Handles HTTP requests for community forum listing, thread details, and thread CRUD.
 */
final class ForumController extends AppController
{
    private const string CREATE_CSRF_KEY = 'forum_thread_create';
    private const string EDIT_CSRF_KEY = 'forum_thread_edit';
    private const string DELETE_CSRF_KEY = 'forum_thread_delete';
    private const string MODERATE_CSRF_KEY = 'forum_thread_moderate';
    private const string REPLY_CREATE_CSRF_KEY = 'forum_reply_create';
    private const string REPLY_EDIT_CSRF_KEY = 'forum_reply_edit';
    private const string REPLY_DELETE_CSRF_KEY = 'forum_reply_delete';

    public function __construct(
        private ForumService $forumService,
        AuthService $authService,
        CsrfService $csrfService,
    ) {
        parent::__construct($authService, $csrfService);
    }

    public function index(): void
    {
        $query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        $language = is_string($_GET['language'] ?? null) ? trim($_GET['language']) : '';
        $category = is_string($_GET['category'] ?? null) ? trim($_GET['category']) : '';
        $sort = is_string($_GET['sort'] ?? null) ? trim($_GET['sort']) : 'newest';

        $normalizedLang = array_key_exists($language, ForumThread::ALLOWED_LANGUAGES) ? $language : '';
        $normalizedCat = array_key_exists($category, ForumThread::ALLOWED_CATEGORIES) ? $category : '';
        $normalizedSort = in_array($sort, ForumService::ALLOWED_SORTS, true) ? $sort : 'newest';

        $threads = $this->forumService->listThreads(
            $this->getCurrentUser(),
            $query,
            $normalizedLang !== '' ? $normalizedLang : null,
            $normalizedCat !== '' ? $normalizedCat : null,
            $normalizedSort,
        );

        $this->render('forum-index', [
            'pageTitle' => 'VocabHub — Forum',
            'styles' => ['/css/forum.css'],
            'threads' => $threads,
            'filters' => [
                'q' => $query,
                'language' => $normalizedLang,
                'category' => $normalizedCat,
                'sort' => $normalizedSort,
            ],
            'languages' => ForumThread::ALLOWED_LANGUAGES,
            'categories' => ForumThread::ALLOWED_CATEGORIES,
        ]);
    }

    public function show(int $id): void
    {
        $currentUser = $this->getCurrentUser();
        $data = $this->forumService->getThreadWithReplies($id, $currentUser);
        if ($data === null) {
            $this->renderNotFound();
            return;
        }

        $this->renderThreadView($data['thread'], $data['replies'], $currentUser);
    }

    public function create(): void
    {
        $user = $this->requireAuthenticatedUser('Zaloguj się, aby utworzyć nowy wątek.');
        if ($user === null) {
            return;
        }

        $formConfig = $this->buildCreateFormConfig();

        if (!$this->isPost()) {
            $this->renderThreadForm($formConfig);
            return;
        }

        $dto = $this->extractThreadDto($_POST);
        $old = $this->dtoToOldData($dto);

        if (!$this->hasValidCsrf($formConfig['csrfKey'])) {
            http_response_code(403);
            $this->renderThreadForm(
                $formConfig,
                ['Nieprawidłowy lub wygasły token bezpieczeństwa (CSRF). Odśwież formularz i spróbuj ponownie.'],
                $old,
            );
            return;
        }

        try {
            $thread = $this->forumService->createThread($dto, $user);
        } catch (ValidationException $exception) {
            http_response_code(422);
            $this->renderThreadForm($formConfig, $exception->getErrors(), $old);
            return;
        } catch (PDOException $exception) {
            error_log('Forum thread create error: ' . $exception->getMessage());
            http_response_code(500);
            $this->renderThreadForm(
                $formConfig,
                ['Nie udało się zapisać wątku w bazie danych. Spróbuj ponownie.'],
                $old,
            );
            return;
        }

        $this->redirect('/forum/' . (int) $thread->getId());
    }

    public function edit(int $id): void
    {
        $user = $this->requireAuthenticatedUser('Zaloguj się, aby edytować wątek.');
        if ($user === null) {
            return;
        }

        $thread = $this->forumService->getThread($id, $user);
        if ($thread === null) {
            $this->renderNotFound();
            return;
        }

        if (!$thread->canBeManagedBy($user)) {
            $this->renderForbidden('Nie masz uprawnień do edycji tego wątku.');
            return;
        }

        $formConfig = $this->buildEditFormConfig($thread);

        if (!$this->isPost()) {
            $this->renderThreadForm($formConfig, old: [
                'title' => $thread->getTitle(),
                'body' => $thread->getBody(),
                'language' => $thread->getLanguage(),
                'category' => $thread->getCategory(),
            ]);
            return;
        }

        $dto = $this->extractThreadDto($_POST);
        $old = $this->dtoToOldData($dto);

        if (!$this->hasValidCsrf($formConfig['csrfKey'])) {
            http_response_code(403);
            $this->renderThreadForm(
                $formConfig,
                ['Nieprawidłowy lub wygasły token bezpieczeństwa (CSRF). Odśwież formularz i spróbuj ponownie.'],
                $old,
            );
            return;
        }

        try {
            $updated = $this->forumService->updateThread($id, $dto);
        } catch (ValidationException $exception) {
            http_response_code(422);
            $this->renderThreadForm($formConfig, $exception->getErrors(), $old);
            return;
        } catch (PDOException $exception) {
            error_log('Forum thread update error: ' . $exception->getMessage());
            http_response_code(500);
            $this->renderThreadForm(
                $formConfig,
                ['Nie udało się zaktualizować wątku w bazie danych. Spróbuj ponownie.'],
                $old,
            );
            return;
        }

        if ($updated === null) {
            $this->renderNotFound();
            return;
        }

        $this->redirect('/forum/' . $id);
    }

    public function delete(int $id): void
    {
        $user = $this->requireAuthenticatedUser();
        if ($user === null) {
            return;
        }

        if (!$this->hasValidCsrf(self::DELETE_CSRF_KEY)) {
            $this->renderForbidden('Nieprawidłowy lub wygasły token bezpieczeństwa (CSRF). Odśwież stronę i spróbuj ponownie.');
            return;
        }

        $thread = $this->forumService->getThread($id, $user);
        if ($thread === null) {
            $this->renderNotFound();
            return;
        }

        if (!$thread->canBeManagedBy($user)) {
            $this->renderForbidden('Nie masz uprawnień do usunięcia tego wątku.');
            return;
        }

        try {
            $this->forumService->deleteThread($id);
        } catch (PDOException $exception) {
            error_log('Forum thread delete error: ' . $exception->getMessage());
            $this->renderErrorPage(500, 'Błąd serwera', 'Nie udało się usunąć wątku z bazy danych.');
            return;
        }

        $this->redirect('/forum');
    }

    public function togglePin(int $id): void
    {
        $user = $this->requireAuthenticatedUser();
        if ($user === null) {
            return;
        }

        if (!$user->isAdmin()) {
            $this->renderForbidden('Tylko administrator może przypinać wątki.');
            return;
        }

        if (!$this->hasValidCsrf(self::MODERATE_CSRF_KEY)) {
            $this->renderForbidden('Nieprawidłowy lub wygasły token bezpieczeństwa (CSRF).');
            return;
        }

        if ($this->forumService->togglePin($id) === null) {
            $this->renderNotFound();
            return;
        }

        $this->redirect('/forum/' . $id);
    }

    public function toggleLock(int $id): void
    {
        $user = $this->requireAuthenticatedUser();
        if ($user === null) {
            return;
        }

        if (!$user->isAdmin()) {
            $this->renderForbidden('Tylko administrator może zamykać lub otwierać wątki.');
            return;
        }

        if (!$this->hasValidCsrf(self::MODERATE_CSRF_KEY)) {
            $this->renderForbidden('Nieprawidłowy lub wygasły token bezpieczeństwa (CSRF).');
            return;
        }

        if ($this->forumService->toggleLock($id) === null) {
            $this->renderNotFound();
            return;
        }

        $this->redirect('/forum/' . $id);
    }

    public function storeReply(int $id): void
    {
        $user = $this->requireAuthenticatedUser();
        if ($user === null) {
            return;
        }

        if (!$this->hasValidCsrf(self::REPLY_CREATE_CSRF_KEY)) {
            $this->renderForbidden('Nieprawidłowy lub wygasły token bezpieczeństwa (CSRF).');
            return;
        }

        $data = $this->forumService->getThreadWithReplies($id, $user);
        if ($data === null) {
            $this->renderNotFound();
            return;
        }

        $thread = $data['thread'];
        if (!$thread->canReceiveRepliesFrom($user)) {
            $this->renderForbidden('Ten wątek jest zamknięty. Nie można dodawać nowych odpowiedzi.');
            return;
        }

        $body = (string) ($_POST['body'] ?? '');

        try {
            $reply = $this->forumService->createReply($id, $body, $user);
        } catch (ValidationException $exception) {
            http_response_code(422);
            $this->renderThreadView(
                $thread,
                $data['replies'],
                $user,
                implode(' ', $exception->getErrors()),
                $body,
            );
            return;
        } catch (PDOException $exception) {
            error_log('Forum reply create error: ' . $exception->getMessage());
            $this->renderErrorPage(500, 'Błąd serwera', 'Nie udało się zapisać odpowiedzi w bazie danych.');
            return;
        }

        if ($reply === null) {
            $this->renderNotFound();
            return;
        }

        $this->redirect('/forum/' . $id . '#reply-' . (int) $reply->getId());
    }

    public function updateReply(int $id): void
    {
        $user = $this->requireAuthenticatedUser();
        if ($user === null) {
            return;
        }

        if (!$this->hasValidCsrf(self::REPLY_EDIT_CSRF_KEY)) {
            $this->renderForbidden('Nieprawidłowy lub wygasły token bezpieczeństwa (CSRF).');
            return;
        }

        $reply = $this->forumService->getReply($id, $user);
        if ($reply === null) {
            $this->renderNotFound();
            return;
        }

        if (!$reply->canBeManagedBy($user)) {
            $this->renderForbidden('Nie masz uprawnień do edycji tej odpowiedzi.');
            return;
        }

        $data = $this->forumService->getThreadWithReplies($reply->getThreadId(), $user);
        if ($data === null) {
            $this->renderNotFound();
            return;
        }

        $thread = $data['thread'];
        if ($thread->isLocked() && !$user->isAdmin()) {
            $this->renderForbidden('Ten wątek jest zamknięty. Nie można edytować odpowiedzi.');
            return;
        }

        $body = (string) ($_POST['body'] ?? '');

        try {
            $this->forumService->updateReply($id, $body);
        } catch (ValidationException $exception) {
            http_response_code(422);
            $this->renderThreadView(
                $thread,
                $data['replies'],
                $user,
                implode(' ', $exception->getErrors()),
            );
            return;
        } catch (PDOException $exception) {
            error_log('Forum reply update error: ' . $exception->getMessage());
            $this->renderErrorPage(500, 'Błąd serwera', 'Nie udało się zaktualizować odpowiedzi w bazie danych.');
            return;
        }

        $this->redirect('/forum/' . $reply->getThreadId() . '#reply-' . $id);
    }

    public function deleteReply(int $id): void
    {
        $user = $this->requireAuthenticatedUser();
        if ($user === null) {
            return;
        }

        if (!$this->hasValidCsrf(self::REPLY_DELETE_CSRF_KEY)) {
            $this->renderForbidden('Nieprawidłowy lub wygasły token bezpieczeństwa (CSRF).');
            return;
        }

        $reply = $this->forumService->getReply($id, $user);
        if ($reply === null) {
            $this->renderNotFound();
            return;
        }

        if (!$reply->canBeManagedBy($user)) {
            $this->renderForbidden('Nie masz uprawnień do usunięcia tej odpowiedzi.');
            return;
        }

        $threadId = $reply->getThreadId();

        try {
            $this->forumService->deleteReply($id);
        } catch (PDOException $exception) {
            error_log('Forum reply delete error: ' . $exception->getMessage());
            $this->renderErrorPage(500, 'Błąd serwera', 'Nie udało się usunąć odpowiedzi z bazy danych.');
            return;
        }

        $this->redirect('/forum/' . $threadId);
    }

    /**
     * @return array{pageTitle: string, formHeading: string, formAction: string, cancelUrl: string, submitLabel: string, csrfKey: string, deleteAction: ?string}
     */
    private function buildCreateFormConfig(): array
    {
        return [
            'pageTitle' => 'Nowy wątek — Forum',
            'formHeading' => 'Utwórz nowy wątek',
            'formAction' => '/forum/create',
            'cancelUrl' => '/forum',
            'submitLabel' => 'Opublikuj wątek',
            'csrfKey' => self::CREATE_CSRF_KEY,
            'deleteAction' => null,
        ];
    }

    /**
     * @return array{pageTitle: string, formHeading: string, formAction: string, cancelUrl: string, submitLabel: string, csrfKey: string, deleteAction: ?string}
     */
    private function buildEditFormConfig(ForumThread $thread): array
    {
        $threadId = (int) $thread->getId();

        return [
            'pageTitle' => 'Edytuj wątek: ' . $thread->getTitle(),
            'formHeading' => 'Edytuj wątek',
            'formAction' => '/forum/' . $threadId . '/edit',
            'cancelUrl' => '/forum/' . $threadId,
            'submitLabel' => 'Zapisz zmiany',
            'csrfKey' => self::EDIT_CSRF_KEY,
            'deleteAction' => '/forum/' . $threadId . '/delete',
        ];
    }

    /**
     * @param array<string, mixed> $input
     */
    private function extractThreadDto(array $input): ForumThreadDTO
    {
        return new ForumThreadDTO(
            (string) ($input['title'] ?? ''),
            (string) ($input['body'] ?? ''),
            (string) ($input['language'] ?? 'general'),
            (string) ($input['category'] ?? 'general'),
        );
    }

    /**
     * @return array{title: string, body: string, language: string, category: string}
     */
    private function dtoToOldData(ForumThreadDTO $dto): array
    {
        return [
            'title' => $dto->title,
            'body' => $dto->body,
            'language' => $dto->language,
            'category' => $dto->category,
        ];
    }

    private function hasValidCsrf(string $csrfKey): bool
    {
        $submittedToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
            ? $_POST['csrf_token']
            : null;

        return $this->csrfService?->validateToken($submittedToken, $csrfKey) ?? false;
    }

    /**
     * @param array{pageTitle: string, formHeading: string, formAction: string, cancelUrl: string, submitLabel: string, csrfKey: string, deleteAction: ?string} $formConfig
     * @param list<string> $errors
     * @param array{title?: string, body?: string, language?: string, category?: string} $old
     */
    private function renderThreadForm(array $formConfig, array $errors = [], array $old = []): void
    {
        $defaults = [
            'title' => '',
            'body' => '',
            'language' => 'general',
            'category' => 'general',
        ];

        $this->render('forum-form', [
            'pageTitle' => $formConfig['pageTitle'],
            'formHeading' => $formConfig['formHeading'],
            'formAction' => $formConfig['formAction'],
            'cancelUrl' => $formConfig['cancelUrl'],
            'submitLabel' => $formConfig['submitLabel'],
            'deleteAction' => $formConfig['deleteAction'],
            'deleteCsrfToken' => $formConfig['deleteAction'] !== null
                ? ($this->csrfService?->getToken(self::DELETE_CSRF_KEY) ?? '')
                : null,
            'csrfToken' => $this->csrfService?->getToken($formConfig['csrfKey']) ?? '',
            'errors' => $errors,
            'old' => array_merge($defaults, $old),
            'languages' => ForumThread::ALLOWED_LANGUAGES,
            'categories' => ForumThread::ALLOWED_CATEGORIES,
            'styles' => ['/css/forum.css'],
            'scripts' => ['/js/forum.js'],
        ]);
    }

    /**
     * @param list<ForumReply> $replies
     */
    private function renderThreadView(
        ForumThread $thread,
        array $replies,
        ?User $currentUser,
        ?string $replyError = null,
        string $replyDraft = '',
    ): void {
        $canManage = $thread->canBeManagedBy($currentUser);
        $isAdmin = $currentUser !== null && $currentUser->isAdmin();
        $canReply = $thread->canReceiveRepliesFrom($currentUser);

        $this->render('forum', [
            'pageTitle' => $thread->getTitle() . ' — Forum',
            'styles' => ['/css/forum.css'],
            'scripts' => ['/js/forum.js'],
            'thread' => $thread,
            'replies' => $replies,
            'canManage' => $canManage,
            'isAdmin' => $isAdmin,
            'canReply' => $canReply,
            'deleteCsrfToken' => $canManage
                ? ($this->csrfService?->getToken(self::DELETE_CSRF_KEY) ?? '')
                : '',
            'moderateCsrfToken' => $isAdmin
                ? ($this->csrfService?->getToken(self::MODERATE_CSRF_KEY) ?? '')
                : '',
            'replyCreateCsrfToken' => $canReply
                ? ($this->csrfService?->getToken(self::REPLY_CREATE_CSRF_KEY) ?? '')
                : '',
            'replyEditCsrfToken' => $currentUser !== null
                ? ($this->csrfService?->getToken(self::REPLY_EDIT_CSRF_KEY) ?? '')
                : '',
            'replyDeleteCsrfToken' => $currentUser !== null
                ? ($this->csrfService?->getToken(self::REPLY_DELETE_CSRF_KEY) ?? '')
                : '',
            'voteCsrfToken' => $currentUser !== null
                ? ($this->csrfService?->getToken(ForumApiController::FORUM_VOTE_CSRF_KEY) ?? '')
                : '',
            'replyError' => $replyError,
            'replyDraft' => $replyDraft,
        ]);
    }
}
