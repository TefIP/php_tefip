<?php

declare(strict_types=1);

namespace TefIP\Enum;

enum QuestionType: string
{
    case List = 'LIST';
    case Button = 'BUTTON';
    case Text = 'TEXT';
    case Phone = 'PHONE';
    case Number = 'NUMBER';
    case Cpf = 'CPF';
    case Cnpj = 'CNPJ';
    case CpfOrCnpj = 'CPFORCNPJ';
    case Email = 'EMAIL';
    case Cep = 'CEP';
    case Date = 'DATE';
    case Time = 'TIME';
    case Money = 'MONEY';
    case Regex = 'REGEX';
}
