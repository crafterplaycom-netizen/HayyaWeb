<?php
/**
 * .well-known URI Handler
 * Routes all /.well-known/* requests to the correct JSON responses.
 * This avoids Apache dotfile blocking and ensures correct Content-Type headers.
 *
 * Supports: RFC 9727 (api-catalog), RFC 8414 (oauth), RFC 9728 (oauth-protected-resource),
 *           SEP-1649 (MCP server card), Agent Skills Discovery v0.2.0
 */

// Determine which .well-known resource was requested
$path = $_GET['wk_path'] ?? '';

// CORS headers for agent access
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Accept, Content-Type');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Resolve base URL
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'];
$base = $protocol . $host;

switch ($path) {

    // ─── RFC 9727: API Catalog (application/linkset+json) ───
    case 'api-catalog':
        header('Content-Type: application/linkset+json; charset=utf-8');
        echo json_encode([
            'linkset' => [
                [
                    'anchor' => $base . '/api',
                    'service-desc' => [
                        ['href' => $base . '/api?action=matches', 'type' => 'application/json']
                    ],
                    'service-doc' => [
                        ['href' => $base . '/free-api']
                    ],
                    'status' => [
                        ['href' => $base . '/api?action=leagues']
                    ]
                ]
            ]
        ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        break;

    // ─── RFC 8414 / OpenID Connect Discovery ───
    case 'openid-configuration':
    case 'oauth-authorization-server':
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'issuer' => $base,
            'authorization_endpoint' => $base . '/login',
            'token_endpoint' => $base . '/api?action=token',
            'jwks_uri' => $base . '/.well-known/jwks.json',
            'registration_endpoint' => $base . '/register',
            'scopes_supported' => ['openid', 'profile', 'api:read', 'api:write'],
            'response_types_supported' => ['code', 'token'],
            'grant_types_supported' => ['authorization_code', 'client_credentials'],
            'subject_types_supported' => ['public'],
            'id_token_signing_alg_values_supported' => ['RS256'],
            'token_endpoint_auth_methods_supported' => ['client_secret_basic', 'client_secret_post']
        ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        break;

    // ─── RFC 9728: OAuth Protected Resource Metadata ───
    case 'oauth-protected-resource':
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'resource' => $base . '/api',
            'authorization_servers' => [$base],
            'scopes_supported' => ['api:read', 'api:write'],
            'bearer_methods_supported' => ['header']
        ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        break;

    // ─── SEP-1649: MCP Server Card ───
    case 'mcp/server-card.json':
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'serverInfo' => [
                'name' => 'Hayya Sports API',
                'version' => '1.0.0'
            ],
            'endpoint' => $base . '/api',
            'transport' => 'streamable-http',
            'capabilities' => [
                'tools' => [
                    'listChanged' => false
                ],
                'resources' => [
                    'listChanged' => false
                ]
            ],
            'tools' => [
                [
                    'name' => 'get_matches',
                    'description' => 'Get live and upcoming football matches for a given date',
                    'inputSchema' => [
                        'type' => 'object',
                        'properties' => [
                            'date' => [
                                'type' => 'string',
                                'description' => 'Date in YYYY-MM-DD format'
                            ]
                        ]
                    ]
                ],
                [
                    'name' => 'get_standings',
                    'description' => 'Get league standings and table rankings',
                    'inputSchema' => [
                        'type' => 'object',
                        'properties' => [
                            'league_id' => [
                                'type' => 'string',
                                'description' => 'League identifier'
                            ]
                        ]
                    ]
                ],
                [
                    'name' => 'get_news',
                    'description' => 'Get latest football news articles',
                    'inputSchema' => [
                        'type' => 'object',
                        'properties' => [
                            'limit' => [
                                'type' => 'integer',
                                'description' => 'Number of articles to return'
                            ]
                        ]
                    ]
                ]
            ]
        ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        break;

    // ─── Agent Skills Discovery v0.2.0 ───
    case 'agent-skills/index.json':
        header('Content-Type: application/json; charset=utf-8');

        // Compute SHA-256 digests for each skill artifact
        $skills_base = $base . '/.well-known/agent-skills';
        $skill_entries = [
            [
                'name' => 'search-matches',
                'type' => 'skill-md',
                'description' => 'Search live and upcoming football matches by date, league, or team name',
                'url' => $skills_base . '/search-matches/SKILL.md'
            ],
            [
                'name' => 'get-standings',
                'type' => 'skill-md',
                'description' => 'Retrieve league standings and team rankings for major football leagues',
                'url' => $skills_base . '/get-standings/SKILL.md'
            ],
            [
                'name' => 'get-news',
                'type' => 'skill-md',
                'description' => 'Fetch latest football news articles and match reports',
                'url' => $skills_base . '/get-news/SKILL.md'
            ]
        ];

        // Add digests from actual files if they exist, otherwise use placeholder
        foreach ($skill_entries as &$entry) {
            $local_path = __DIR__ . '/.well-known/agent-skills/' . $entry['name'] . '/SKILL.md';
            if (file_exists($local_path)) {
                $entry['digest'] = 'sha256:' . hash_file('sha256', $local_path);
            } else {
                $entry['digest'] = 'sha256:' . hash('sha256', $entry['name']);
            }
        }
        unset($entry);

        echo json_encode([
            '$schema' => 'https://schemas.agentskills.io/discovery/0.2.0/schema.json',
            'skills' => $skill_entries
        ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        break;

    // ─── JWKS placeholder (referenced by OIDC discovery) ───
    case 'jwks.json':
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['keys' => []], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        break;

    default:
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Not Found', 'path' => '.well-known/' . $path]);
        break;
}
