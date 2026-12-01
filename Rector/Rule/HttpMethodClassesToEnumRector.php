<?php

declare(strict_types=1);

namespace apivalk\apivalk\Rector\Rule;

use PhpParser\Node\Stmt\Class_;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\Identical;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Instanceof_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Arg;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PHPStan\Type\ObjectType;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\CodeSample;
use Rector\RuleDoc\RuleDefinition;

/**
 * Migrates the Apivalk 3 HTTP method classes to HttpMethodEnum, which plain renames cannot do: an object
 * becomes an enum case, a string constant becomes the case's value, getName() becomes ->value and
 * MethodFactory::create($name) becomes HttpMethodEnum::from(strtoupper($name)).
 */
final class HttpMethodClassesToEnumRector extends AbstractRector
{
    private const string ENUM = 'apivalk\\apivalk\\Http\\Method\\HttpMethodEnum';
    private const string METHOD_FACTORY = 'apivalk\\apivalk\\Http\\Method\\MethodFactory';

    private const array CLASS_TO_CASE = [
        'apivalk\\apivalk\\Http\\Method\\GetMethod' => 'Get',
        'apivalk\\apivalk\\Http\\Method\\PostMethod' => 'Post',
        'apivalk\\apivalk\\Http\\Method\\PutMethod' => 'Put',
        'apivalk\\apivalk\\Http\\Method\\PatchMethod' => 'Patch',
        'apivalk\\apivalk\\Http\\Method\\DeleteMethod' => 'Delete',
        'apivalk\\apivalk\\Http\\Method\\QueryMethod' => 'Query',
    ];

    private const array CONSTANT_TO_CASE = [
        'METHOD_GET' => 'Get',
        'METHOD_POST' => 'Post',
        'METHOD_PUT' => 'Put',
        'METHOD_PATCH' => 'Patch',
        'METHOD_DELETE' => 'Delete',
        'METHOD_QUERY' => 'Query',
    ];

    /** MethodInterface may already have been renamed to the enum by RenameClassRector. */
    private const array CONSTANT_HOLDERS = ['apivalk\\apivalk\\Http\\Method\\MethodInterface', self::ENUM];

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Replace the Apivalk 3 HTTP method classes with HttpMethodEnum', [
            new CodeSample('new GetMethod();', 'HttpMethodEnum::Get;'),
            new CodeSample('$method instanceof PatchMethod;', '$method === HttpMethodEnum::Patch;'),
            new CodeSample('MethodInterface::METHOD_GET;', 'HttpMethodEnum::Get->value;'),
            new CodeSample('$route->getMethod()->getName();', '$route->getMethod()->value;'),
            new CodeSample('MethodFactory::create($name);', 'HttpMethodEnum::from(strtoupper($name));'),
        ]);
    }

    /** @return array<class-string<Node>> */
    #[\Override]
    public function getNodeTypes(): array
    {
        return [New_::class, Instanceof_::class, ClassConstFetch::class, MethodCall::class, StaticCall::class];
    }

    #[\Override]
    public function refactor(Node $node): ?Node
    {
        return match (true) {
            $node instanceof New_ => $this->caseFor($node->class),
            $node instanceof Instanceof_ => $this->refactorInstanceof($node),
            $node instanceof ClassConstFetch => $this->refactorConstant($node),
            $node instanceof MethodCall => $this->refactorGetName($node),
            $node instanceof StaticCall => $this->refactorMethodFactory($node),
            default => null,
        };
    }

    private function refactorInstanceof(Instanceof_ $instanceof): ?Identical
    {
        $case = $this->caseFor($instanceof->class);

        return $case instanceof ClassConstFetch ? new Identical($instanceof->expr, $case) : null;
    }

    private function refactorConstant(ClassConstFetch $classConstFetch): ?PropertyFetch
    {
        if (!$classConstFetch->class instanceof Name
            || !\in_array($this->getName($classConstFetch->class), self::CONSTANT_HOLDERS, true)
        ) {
            return null;
        }

        $case = self::CONSTANT_TO_CASE[$this->getName($classConstFetch->name) ?? ''] ?? null;
        if ($case === null) {
            return null;
        }

        return new PropertyFetch(new ClassConstFetch(new FullyQualified(self::ENUM), $case), 'value');
    }

    private function refactorGetName(MethodCall $methodCall): ?PropertyFetch
    {
        if (!$this->isName($methodCall->name, 'getName') || $methodCall->args !== []) {
            return null;
        }

        if (!$this->isObjectType($methodCall->var, new ObjectType(self::ENUM))) {
            return null;
        }

        return new PropertyFetch($methodCall->var, 'value');
    }

    /** MethodFactory accepted any casing, the enum values are upper case. */
    private function refactorMethodFactory(StaticCall $staticCall): ?StaticCall
    {
        if (!$staticCall->class instanceof Name
            || $this->getName($staticCall->class) !== self::METHOD_FACTORY
            || !$this->isName($staticCall->name, 'create')
            || \count($staticCall->args) !== 1
            || !$staticCall->args[0] instanceof Arg
        ) {
            return null;
        }

        return new StaticCall(
            new FullyQualified(self::ENUM),
            'from',
            [new Arg(new FuncCall(new Name('strtoupper'), [$staticCall->args[0]]))]
        );
    }

    private function caseFor(Name|Expr|Class_ $class): ?ClassConstFetch
    {
        if (!$class instanceof Name) {
            return null;
        }

        $case = self::CLASS_TO_CASE[$this->getName($class)] ?? null;

        return $case === null ? null : new ClassConstFetch(new FullyQualified(self::ENUM), new Identifier($case));
    }
}
