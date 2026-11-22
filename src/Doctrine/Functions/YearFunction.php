<?php
// src/Doctrine/Functions/YearFunction.php
namespace App\Doctrine\Functions;

use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\Parser;
use Doctrine\ORM\Query\SqlWalker;
use Doctrine\ORM\Query\TokenType; // Use TokenType instead of Lexer

class YearFunction extends FunctionNode
{
    public $date;

    public function getSql(SqlWalker $sqlWalker): string
    {
        return 'YEAR(' . $this->date->dispatch($sqlWalker) . ')';
    }

    public function parse(Parser $parser): void
    {
        $parser->match(TokenType::T_IDENTIFIER); // Use TokenType::T_IDENTIFIER
        $parser->match(TokenType::T_OPEN_PARENTHESIS); // Use TokenType::T_OPEN_PARENTHESIS
        $this->date = $parser->ArithmeticPrimary();
        $parser->match(TokenType::T_CLOSE_PARENTHESIS); // Use TokenType::T_CLOSE_PARENTHESIS
    }
}