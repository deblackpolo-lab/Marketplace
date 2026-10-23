<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\Stage15DatabaseGuard as Guard;

/** Source/token checks only: migration files are NEVER included or instantiated. */
final class Stage15MigrationDefinitionTest extends TestCase
{
    public static function definitions(): iterable
    {
        $id = ['integer', ['true'], false];
        $i = ['integer', [], true];
        $v = static fn (int $length = 255): array => ['string', [$length], true];
        $d = ['decimal', [18, 2], true];
        $date = ['date', [], true];
        $text = ['text', [], true];
        yield 'role' => ['role', ['id' => $id, 'lib' => $v()], []];
        yield 'vue' => ['vue', ['id' => $id, 'lib' => $v()], [['lib']]];
        yield 'type_permission' => ['type_permission', ['id' => $id, 'lib' => $v()], [['lib']]];
        yield 'user' => ['user', ['id' => $id, 'login' => $v(), 'password' => $v(), 'role' => $v(), 'nom_user' => $v(), 'prenom' => $v(), 'sexe' => $v(), 'adresse' => $v(), 'photo' => $v(), 'tel' => $v()], [['login']]];
        yield 'commande' => ['commande', ['id' => $id, 'reference' => $v(), 'client_id' => $i, 'etat' => $v(100), 'etat1' => $v(100), 'datecmde' => $date, 'montant' => $d], [['client_id', 'etat'], ['etat1']]];
        yield 'ligne_commande' => ['ligne_commande', ['id' => $id, 'commande_id' => $i, 'produit_id' => $i, 'client_id' => $i, 'qte' => $i, 'etat' => $v(100), 'somligne' => $d, 'etat1' => $v(100)], [['commande_id', 'client_id', 'produit_id'], ['client_id', 'etat'], ['produit_id']]];
        yield 'transaction' => ['transaction', [
            'id' => $id, 'commande_id' => $i, 'client_id' => $i, 'montant' => $d, 'datecmde' => $date,
            'stripe_id' => $v(), 'email' => $v(), 'status' => $v(50), 'nom' => $v(),
            'datepaie' => $date, 'heurepaie' => ['time', [], true], 'payment' => $v(),
            'paypal_id' => $v(), 'fichier_preuve' => $text, 'zelle_id' => $v(),
            'tel' => $v(100), 'tx_reference' => $v(), 'message' => $text, 'updated_at' => ['datetime', [], true],
        ], [['commande_id'], ['client_id', 'status', 'id'], ['status'], ['tx_reference']]];
        yield 'permission' => ['permission', ['id' => $id, 'role_id' => $i], [['role_id']]];
        yield 'ligne_permission' => ['ligne_permission', ['id' => $id, 'permission_id' => $i, 'vue_id' => $i, 'role_id' => $i, 'typepermission_id' => $i], [['permission_id'], ['role_id', 'vue_id', 'typepermission_id']]];
    }

    #[DataProvider('definitions')]
    public function testApprovedDefinitionsWithoutExecutingMigrations(string $table, array $expectedColumns, array $expectedIndexes): void
    {
        $name = array_search($table, Guard::MIGRATIONS, true);
        self::assertIsString($name);
        $root = dirname(__DIR__, 2);
        $path = $root.'/database/migrations/'.$name;
        self::assertFileExists($path);
        Guard::assertMigrationPaths($root, [$path]);
        $source = file_get_contents($path);
        $code = '';
        foreach (token_get_all($source, TOKEN_PARSE) as $token) {
            if (is_array($token)) {
                self::assertNotContains($token[0], [T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE, T_EVAL, T_EXIT]);
                if (!in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                    $code .= $token[1];
                }
            } else {
                $code .= $token;
            }
        }
        self::assertMatchesRegularExpression('/\$table\s*->\s*engine\s*=\s*[\'"]InnoDB[\'"]\s*;/', $code);
        self::assertSame(1, preg_match_all('/Schema\s*::\s*create\s*\(\s*[\'"]'.preg_quote($table, '/').'[\'"]\s*,/', $code));
        self::assertSame(1, preg_match_all('/Schema\s*::\s*dropIfExists\s*\(\s*[\'"]'.preg_quote($table, '/').'[\'"]\s*\)/', $code));
        self::assertDoesNotMatchRegularExpression('/->\s*(?:id|foreignId|foreign|unique|enum|check|unsigned|timestamps|timestamp|default|cascadeOnDelete|constrained)\s*\(|Schema\s*::\s*(?:table|hasTable|connection)\s*\(/i', $code);
        preg_match_all('/\$table\s*->\s*(\w+)\s*\(/', $code, $blueprintCalls);
        foreach ($blueprintCalls[1] as $method) {
            self::assertContains(strtolower($method), ['integer', 'string', 'text', 'decimal', 'datetime', 'date', 'time', 'index'], 'No unapproved blueprint method.');
        }

        preg_match_all('/\$table\s*->\s*(integer|string|text|decimal|dateTime|date|time)\s*\(\s*[\'"]([^\'"]+)[\'"]([^)]*)\)(\s*->\s*nullable\s*\(\s*\))?/i', $code, $matches, PREG_SET_ORDER);
        $columns = [];
        foreach ($matches as $match) {
            $type = strtolower($match[1]);
            $arguments = array_values(array_filter(array_map('trim', explode(',', ltrim(trim($match[3]), ','))), static fn (string $part): bool => $part !== ''));
            if ($type === 'string' && $arguments === []) {
                $arguments = [255];
            } else {
                $arguments = array_map(static fn (string $argument): int|string => ctype_digit($argument) ? (int) $argument : $argument, $arguments);
            }
            self::assertArrayNotHasKey($match[2], $columns);
            $columns[$match[2]] = [$type, $arguments, isset($match[4]) && trim($match[4]) !== ''];
        }
        self::assertSame($expectedColumns, $columns, 'Exact signed types, widths, precision, field order and nullable contract.');

        preg_match_all('/\$table\s*->\s*index\s*\(([^;]+)\)\s*;/', $code, $indexMatches);
        $indexes = [];
        foreach ($indexMatches[1] as $expression) {
            $firstArgument = str_starts_with(trim($expression), '[') ? substr($expression, 0, strpos($expression, ']') + 1) : explode(',', $expression, 2)[0];
            preg_match_all('/[\'"]([^\'"]+)[\'"]/', $firstArgument, $names);
            $indexes[] = $names[1];
        }
        self::assertSame(self::orderedIndexes($expectedIndexes), self::orderedIndexes($indexes), 'Approved nonunique indexes only, including composite column order.');
    }

    private static function orderedIndexes(array $indexes): array
    {
        usort($indexes, static fn (array $left, array $right): int => strcmp(json_encode($left, JSON_THROW_ON_ERROR), json_encode($right, JSON_THROW_ON_ERROR)));

        return $indexes;
    }

    public function testCompositeIndexComparisonPreservesColumnOrder(): void
    {
        self::assertNotSame(self::orderedIndexes([['client_id', 'etat'], ['produit_id']]), self::orderedIndexes([['etat', 'client_id'], ['produit_id']]));
        self::assertSame(self::orderedIndexes([['produit_id'], ['client_id', 'etat']]), self::orderedIndexes([['client_id', 'etat'], ['produit_id']]));
    }

    public function testExplicitExecutionSetExcludesScaffoldAndUndefinedOffre(): void
    {
        self::assertCount(15, Guard::MIGRATIONS);
        self::assertSame(['information', 'categorie', 'client', 'produit', 'seller', 'similaire'], array_slice(array_values(Guard::MIGRATIONS), 0, 6));
        self::assertSame(['role', 'vue', 'type_permission', 'user', 'commande', 'ligne_commande', 'transaction', 'permission', 'ligne_permission'], array_slice(array_values(Guard::MIGRATIONS), 6));
        foreach (['users', 'password_resets', 'failed_jobs', 'offre'] as $excluded) {
            self::assertNotContains($excluded, Guard::MIGRATIONS);
        }
        Guard::assertMigrationPaths(dirname(__DIR__, 2), array_map(static fn (string $name): string => dirname(__DIR__, 2).'/database/migrations/'.$name, array_keys(Guard::MIGRATIONS)));
    }
}
