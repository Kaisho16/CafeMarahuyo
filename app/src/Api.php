<?php

declare(strict_types=1);

namespace App;

/**
 * Small helper for JSON endpoints in public/api/.
 *
 *   Api::run(function (Api $api) {
 *       $user = Auth::requireApi();
 *       return match ($api->action()) { 'list' => ..., default => $api->unknownAction() };
 *   });
 *
 * Reads use GET; writes use POST with a JSON body and the X-CSRF-Token header.
 */
final class Api
{
    /** @var array<string,mixed> */
    private array $body;

    private function __construct()
    {
        $this->body = [];
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $raw = file_get_contents('php://input') ?: '';
            if ($raw !== '') {
                $decoded = json_decode($raw, true);
                if (!is_array($decoded)) {
                    throw new HttpError(400, 'The request body must be JSON.');
                }
                $this->body = $decoded;
            }
        }
    }

    public static function run(callable $handler): never
    {
        try {
            $api = new self();
            $result = $handler($api);
            Http::json(['ok' => true, 'data' => $result]);
        } catch (HttpError $e) {
            Http::json(['ok' => false, 'error' => $e->getMessage(), 'fields' => (object) $e->fields], $e->status);
        } catch (DbException $e) {
            Http::json(['ok' => false, 'error' => $e->getMessage()], $e->isUserFacing() ? 409 : 500);
        } catch (\Throwable $e) {
            error_log((string) $e);
            Http::json(['ok' => false, 'error' => 'Something went wrong. Please try again.'], 500);
        }
    }

    public function action(): string
    {
        $action = $_GET['action'] ?? '';
        return is_string($action) ? $action : '';
    }

    public function method(): string
    {
        return $_SERVER['REQUEST_METHOD'] ?? 'GET';
    }

    /** Ensures the request is a POST with a valid CSRF token. */
    public function requirePost(): void
    {
        if ($this->method() !== 'POST') {
            throw new HttpError(405, 'This action requires POST.');
        }
        if (!Csrf::isValid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            throw new HttpError(419, 'Your session token is out of date. Refresh the page and try again.');
        }
    }

    /** @return array<string,mixed> */
    public function body(): array
    {
        return $this->body;
    }

    /** @return array<string,mixed> */
    public function query(): array
    {
        return $_GET;
    }

    public function validator(?array $source = null): Validator
    {
        return new Validator($source ?? ($this->method() === 'POST' ? $this->body : $_GET));
    }

    public function unknownAction(): never
    {
        throw new HttpError(404, 'Unknown action.');
    }
}
