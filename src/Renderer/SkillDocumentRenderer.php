<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusAgentSkills\Renderer;

use Koh\SyliusAgentContracts\Context\AgentContext;
use Koh\SyliusAgentContracts\Model\AgentSkill;

/**
 * Renders one skill as the SKILL.md the index points at.
 *
 * The document opens with the YAML frontmatter (`name`, `description`) that the
 * Agent Skills specification requires (https://agentskills.io/specification);
 * `name` is the skill id, the same value the index lists. The digest is taken
 * over these final bytes, frontmatter included.
 *
 * The index carries a SHA-256 digest of each artifact, so whatever is served
 * here has to be byte-identical to whatever the digest was computed over. Both
 * go through this one method for exactly that reason — a document rendered in
 * one place and hashed in another drifts the first time either changes.
 */
final class SkillDocumentRenderer
{
    public function render(AgentSkill $skill, AgentContext $context): string
    {
        $out = "---\n";
        $out .= 'name: '.$skill->id."\n";
        $out .= 'description: '.$this->yamlScalar($this->oneLine($skill->description))."\n";
        $out .= "---\n\n";
        $out .= '# '.$skill->name."\n\n".$skill->description."\n";

        if ([] !== $skill->tags) {
            $out .= "\n**Tags:** ".implode(', ', $skill->tags)."\n";
        }

        $out .= "\n## Interface\n\n";
        $out .= '- **Input:** '.implode(', ', $skill->inputModes)."\n";
        $out .= '- **Output:** '.implode(', ', $skill->outputModes)."\n";

        $out .= "\n## Access\n\n";
        $out .= 'See '.$context->url('/auth.md')." for how to authenticate.\n";

        return $out;
    }

    /** The Agent Skills spec wants a single-line description of at most 1024 characters. */
    private function oneLine(string $text): string
    {
        $line = trim((string) preg_replace('/\s+/u', ' ', $text));

        return mb_substr($line, 0, 1024);
    }

    /** A JSON string is a valid double-quoted YAML scalar, so quoting is always safe. */
    private function yamlScalar(string $value): string
    {
        return json_encode($value, \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR);
    }

    public function digest(string $document): string
    {
        return 'sha256:'.hash('sha256', $document);
    }
}
