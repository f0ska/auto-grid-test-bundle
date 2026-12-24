<?php
/*
 * This file is part of the F0ska/AutoGridTest package.
 *
 * (c) Victor Shvets
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace F0ska\AutoGridTestBundle\Tests\Fixtures\Doctrine;

use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\AST\Node;
use Doctrine\ORM\Query\Parser;
use Doctrine\ORM\Query\SqlWalker;
use Doctrine\ORM\Query\TokenType;

/**
 * DQL function FIELD(path, :values): position of a value in a list, as the function FIELD() of MariaDB, for SQLite.
 */
final class FieldFunction extends FunctionNode
{
    private Node|string $path;

    private Node $values;

    public function parse(Parser $parser): void
    {
        $parser->match(TokenType::T_IDENTIFIER);
        $parser->match(TokenType::T_OPEN_PARENTHESIS);
        $this->path = $parser->ArithmeticPrimary();
        $parser->match(TokenType::T_COMMA);
        $this->values = $parser->InputParameter();
        $parser->match(TokenType::T_CLOSE_PARENTHESIS);
    }

    public function getSql(SqlWalker $sqlWalker): string
    {
        return sprintf(
            '(SELECT key FROM json_each(json_array(%s)) WHERE value = %s)',
            $this->values->dispatch($sqlWalker),
            $sqlWalker->walkArithmeticPrimary($this->path)
        );
    }
}
