<?php

/**
 * BearerTokenAuth
 *
 * Matomo n'accepte le jeton d'API que dans le paramètre `token_auth`.
 * Ce plugin permet aussi de l'envoyer dans l'en-tête HTTP
 * `Authorization: Bearer <token>` : il recopie alors le jeton dans
 * $_POST['token_auth'] avant que Matomo n'authentifie la requête.
 *
 * Restrictions volontaires :
 *  - requêtes POST uniquement (compatible avec les jetons « requêtes sécurisées seulement ») ;
 *  - module=API uniquement ;
 *  - ne remplace jamais un token_auth déjà présent dans la requête ;
 *  - jeton alphanumérique de 16 à 128 caractères, sinon l'en-tête est ignoré.
 *
 * Le jeton reste soumis aux droits de l'utilisateur auquel il appartient.
 */

namespace Piwik\Plugins\BearerTokenAuth;

class BearerTokenAuth extends \Piwik\Plugin
{
    public function registerEvents()
    {
        return [
            // « before » : s'exécute avant le plugin Login, qui lit token_auth.
            'Request.initAuthenticationObject' => ['function' => 'injectTokenAuth', 'before' => true],
        ];
    }

    public function injectTokenAuth()
    {
        self::copyBearerToTokenAuth();
    }

    public static function copyBearerToTokenAuth(): void
    {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            return;
        }
        if (isset($_GET['token_auth']) || isset($_POST['token_auth'])) {
            return;
        }
        $module = $_POST['module'] ?? $_GET['module'] ?? '';
        if ($module !== 'API') {
            return;
        }
        if (!preg_match('/^Bearer\s+([A-Za-z0-9]{16,128})\s*$/', self::getAuthorizationHeader(), $matches)) {
            return;
        }
        $_POST['token_auth'] = $matches[1];
    }

    private static function getAuthorizationHeader(): string
    {
        foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION'] as $key) {
            if (!empty($_SERVER[$key]) && is_string($_SERVER[$key])) {
                return $_SERVER[$key];
            }
        }
        // Apache + mod_php ne place pas toujours l'en-tête Authorization dans $_SERVER.
        if (function_exists('getallheaders')) {
            foreach ((array) getallheaders() as $name => $value) {
                if (strcasecmp((string) $name, 'Authorization') === 0 && is_string($value)) {
                    return $value;
                }
            }
        }
        return '';
    }
}
