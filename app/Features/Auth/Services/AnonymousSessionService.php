

class AnonymousSessionService
{

    public function terminate(User $user): void
    {
        throw_unless($user->isAnonymous(), LogicException::class, 'Only anonymous sessions can be terminated.');

        DB::transaction(static function () use ($user): void {
            $user->tokens()->delete();
            $user->forceDelete();
        });
    }}