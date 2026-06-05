# php-migration-tool

AI-powered CLI tool for migrating legacy PHP projects (no framework) to modern PHP versions.

Combines **MCP (Model Context Protocol)**, **specialized subagents**, and **Spec-Driven Development** to produce traceable, auditable, and safe migrations — with human review at every step.

---

## How it works

The workflow is divided into **5 sequential phases**. The AI produces auditable artifacts (reports, specs, PRs) that you validate before moving forward. No code is migrated without an approved contract.

```
Phase 1 — Automated audit           →  reports/audit-report.md
          ↓ [gate: you define the scope]
Phase 2 — Spec-Driven Development   →  specs/[module].spec.md
          ↓ [gate: you approve each spec]
Phase 3 — Implementation            →  one PR per module on GitHub
          ↓ [gate: code review]
Phase 4 — Automated validation      →  reports/test-report.md
          ↓ [gate: you approve the report]
Phase 5 — Delivery                  →  CHANGELOG + release + client report
```

---

## Requirements

- [Claude Code](https://claude.ai/code) installed
- PHP available in PATH
- Composer in the legacy project

```bash
# Install analysis dependencies in the legacy project
composer require --dev rector/rector
composer require --dev phpstan/phpstan
composer require --dev phpunit/phpunit
composer require --dev friendsofphp/php-cs-fixer
```

---

## Quick start

```bash
# 1. Clone the tool
git clone https://github.com/[your-username]/php-migration-tool
cd php-migration-tool

# 2. Configure the project
cp migration.config.example.json migration.config.json
# edit: source_path, php_version_from, php_version_to, project name

# 3. Open in Claude Code
claude .

# 4. Start
> phase 1
```

Claude reads `CLAUDE.md` automatically, validates the config, and waits for your command.

---

## Configuration

Edit `migration.config.json` (not committed to git — client data stays local):

```json
{
  "project": {
    "name": "Project Name",
    "source_path": "/absolute/path/to/legacy/project",
    "php_version_from": "7.2",
    "php_version_to": "8.4"
  },
  "github": {
    "repo": "org/repository",
    "create_issues": true
  }
}
```

### Supported version pairs

| From \ To | 8.0 | 8.1 | 8.2 | 8.3 | 8.4 |
|:---------:|:---:|:---:|:---:|:---:|:---:|
| 5.6 | ✅ | ✅ | ✅ | ✅ | ✅ |
| 7.0 | ✅ | ✅ | ✅ | ✅ | ✅ |
| 7.2 | ✅ | ✅ | ✅ | ✅ | ✅ |
| 7.4 | ✅ | ✅ | ✅ | ✅ | ✅ |

---

## Repository structure

```
php-migration-tool/
├── CLAUDE.md                          ← Claude Code entry point
├── migration.config.example.json      ← copy and fill in per project
│
├── agents/
│   ├── orchestrator.md                ← main orchestrator
│   ├── phase-1-auditor.md             ← static analysis subagent
│   ├── phase-2-specwriter.md          ← Spec-Driven Development subagent
│   ├── phase-3-migrator.md            ← spec-guided implementation subagent
│   ├── phase-4-validator.md           ← testing and contract validation subagent
│   └── phase-5-documenter.md          ← delivery and documentation subagent
│
├── specs/                             ← created in Phase 2, versioned in git
├── reports/                           ← created in Phases 1 and 4
│
├── templates/
│   ├── module.spec.md                 ← per-module spec template
│   ├── audit-report.md                ← audit report template
│   └── client-report.md              ← executive report template
│
├── rules/
│   ├── php56-to-84.md                 ← compatibility rules per version pair
│   ├── php72-to-84.md                 ← reference rule for this project
│   └── ...
│
├── rector/
│   └── rector-php84.php              ← Rector config per target version
│
└── docs/
    ├── PRD-php-migration-tool.md
    ├── phase-1-audit.md
    └── complete-workflow.md
```

---

## MCPs used

| MCP | Purpose |
|-----|---------|
| **MCP Filesystem** | Recursive read of the legacy project (read-only) and artifact writing |
| **MCP Shell** | Running Rector, PHPStan, PHP-CS-Fixer, PHPUnit |
| **MCP GitHub** | Automated branches, PRs, issues, and releases |

---

## Why Spec-Driven Development?

Legacy PHP without tests has no explicit contract. The expected behavior lives inside the code, in comments, and in the client's head. Before migrating anything, the **spec externalizes that contract**.

The flow:
1. The subagent reads the legacy code and **writes what the module does** in structured language
2. You review and **approve the spec** — this is the only moment where behavior is decided
3. The implementation subagent uses the spec as its source of truth, **not the legacy code**

If the client later complains that "the system changed", you open the approved spec and show: the behavior was documented, reviewed, and approved before a single line was written.

---

## Available commands in Claude Code

| Command | What it does |
|---------|-------------|
| `phase 1` | Static audit of the legacy project |
| `phase 2` | Generate specs for prioritized modules |
| `phase 3` | Migrate modules with approved specs |
| `phase 4` | Validate behavioral equivalence |
| `phase 5` | Generate deliverables and release |
| `all` | Full pipeline with gates between phases |
| `status` | Current state of each phase |
| `deps` | Check installed tools |

---

## Reuse across multiple projects

The tool contains no data from any specific project. To use it with a new client:

1. Create a new `migration.config.json` with the project's data
2. Run normally starting from Phase 1

No tool files are modified between projects. `migration.config.json` is in `.gitignore` — client data stays only on your machine.

---

## What ends up in the client's repository

At the end of the migration, the client's repository contains:

```
specs/                        ← approved contracts for each module
reports/audit-report.md       ← initial state of the project
reports/test-report.md        ← validation results
docs/migration-decisions.md   ← recorded technical decisions
docs/client-report.md         ← executive report for the client
CHANGELOG.md                  ← what changed and why
```

Full process traceability — every decision made during the migration is documented.

---

## Tech stack

| Tool | Role |
|------|------|
| [Claude Code](https://claude.ai/code) | Agent orchestration |
| [Rector](https://getrector.com/) | Safe automated refactoring |
| [PHPStan](https://phpstan.org/) | Static analysis |
| [PHP-CS-Fixer](https://cs.symfony.com/) | PSR-12 formatting |
| [PHPUnit](https://phpunit.de/) | Unit testing |
| [MCP GitHub](https://modelcontextprotocol.io/) | Agent-driven versioning |

---

## Contributing

Contributions are welcome, especially:

- New `rules/` files for version pairs not yet covered
- `rector/` configs for intermediate versions
- Agent prompt improvements based on real-world cases

Please open an issue describing the use case before submitting a PR.

---

## License

MIT — see [LICENSE](LICENSE) for details.

---

*Built for personal use and portfolio. If this project helped you, drop a ⭐*
