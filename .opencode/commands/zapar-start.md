---
description: Move the session to the worktree that owns a branch
agent: build
---

Resuelve el worktree de "$ARGUMENTS" y mueve la sesión antes de tocar un archivo.

!`bash scripts/worktree.sh path "$ARGUMENTS" 2>&1 || true`
!`bash scripts/worktree.sh doctor --json 2>&1 || true`

Llama a `tools.opencode.session.move` con el directorio impreso. No ejecutes nada dependiente del
destino en la misma llamada. Después reporta rama, HEAD, limpio o sucio, el merge-base con `main` y
cualquier finding de `doctor`.

Si el worktree no existe, dilo y ejecuta `bash scripts/worktree.sh ensure "$ARGUMENTS" main` antes
de mover la sesión. Si `doctor` trae un `FAIL`, repórtalo y no edites nada.
