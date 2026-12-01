<?php

declare(strict_types=1);

namespace apivalk\apivalk\Rector\Rule;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\CodeSample;
use Rector\RuleDoc\RuleDefinition;

/**
 * Apivalk 4 removed the renderer, the second argument of ApivalkConfiguration. Positional 3.x calls with all six
 * arguments would otherwise shift silently (PHP drops the surplus one, so the localization is lost), and a
 * renderer object would land in the exception handler's place.
 *
 * Only those two shapes are touched. A call that already follows the 4.0 signature never has six arguments
 * and never passes a renderer, so running the rule twice changes nothing.
 */
final class RemoveConfigurationRendererArgumentRector extends AbstractRector
{
    private const string CONFIGURATION = 'apivalk\\apivalk\\ApivalkConfiguration';
    private const int THREE_X_ARGUMENT_COUNT = 6;

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Remove the renderer argument Apivalk 4 dropped from ApivalkConfiguration', [
            new CodeSample(
                'new ApivalkConfiguration($router, null, null, null, null, $localization);',
                'new ApivalkConfiguration($router, null, null, null, $localization);'
            ),
            new CodeSample(
                'new ApivalkConfiguration($router, new JsonRenderer(), $exceptionHandler);',
                'new ApivalkConfiguration($router, $exceptionHandler);'
            ),
        ]);
    }

    /** @return array<class-string<Node>> */
    #[\Override]
    public function getNodeTypes(): array
    {
        return [New_::class];
    }

    #[\Override]
    public function refactor(Node $node): ?Node
    {
        if (!$node instanceof New_
            || !$node->class instanceof Name
            || $this->getName($node->class) !== self::CONFIGURATION
            || !isset($node->args[1])
        ) {
            return null;
        }

        if (\count($node->args) !== self::THREE_X_ARGUMENT_COUNT && !$this->isRenderer($node->args[1])) {
            return null;
        }

        $arguments = $node->args;
        unset($arguments[1]);
        $node->args = array_values($arguments);

        return $node;
    }

    private function isRenderer(Node $argument): bool
    {
        if (!$argument instanceof Arg || !$argument->value instanceof New_ || !$argument->value->class instanceof Name) {
            return false;
        }

        return str_ends_with((string)$this->getName($argument->value->class), 'Renderer');
    }
}
