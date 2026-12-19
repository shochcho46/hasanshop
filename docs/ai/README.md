# AI build kit

| File | Purpose |
|---|---|
| `/CLAUDE.md` | The agent handbook: architecture, conventions, business rules and the design system. It is loaded automatically by Claude Code. |
| `SPEC.md` | The owner's requirements, condensed (P1–P18). |
| `PROGRESS.md` | The live state. Every agent reads it first and updates it last. |
| `prompts/NN-*.md` | One self-contained prompt per build step. |

## Running the steps
- **Manually, one session per step:** open Claude Code in this folder and say:
  > Execute docs/ai/prompts/00-foundation.md. Follow CLAUDE.md strictly.

  Wait until it finishes, then run the next step.
- **Order:**
  - 00 → 01 → (02 ∥ 03) → 04 → 05 → (06 ∥ 07) → 08 → 09 → (10 ∥ 11) → 12 → 13
  - `∥` = these two can run at the same time in two separate sessions, because they own disjoint files.
- **Resuming:** if a session stops mid-step, start a new one with the prompt "Resume step NN using docs/ai/PROGRESS.md".
