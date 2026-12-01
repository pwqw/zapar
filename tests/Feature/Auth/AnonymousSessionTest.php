

class AnonymousSessionTest extends TestCase
{

    #[Test]
    public function requiresBothConsents(): void
    {
        $this
            ->postJson('api/me/anonymous', ['terms' => true])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['privacy']);

        self::assertSame(0, User::query()->where('is_anonymous', true)->count());
    }

    #[Test]
    public function createsAnAnonymousSessionWithoutAnAgeFlag(): void
    {
        $this
            ->postJson('api/me/anonymous', ['terms' => true, 'privacy' => true])
            ->assertOk()
            ->assertJsonStructure(['token', 'audio-token']);

        $anonymousUser = User::query()->where('is_anonymous', true)->sole();

        self::assertEqualsCanonicalizing(
            [ConsentDocument::TERMS, ConsentDocument::PRIVACY],
            ConsentAcceptance::query()->where('user_id', $anonymousUser->id)->pluck('document')->all(),
        );
    }

    #[Test]
    public function createsAnAnonymousSessionWithItsConsent(): void
    {
        $response = $this->startAnonymousSession()->assertOk()->assertJsonStructure(['token', 'audio-token']);

        $anonymousUser = User::query()->where('is_anonymous', true)->sole();

        self::assertSame('strange being', $anonymousUser->name);
        self::assertNotNull($anonymousUser->last_activity_at);

        $acceptances = ConsentAcceptance::query()->where('user_id', $anonymousUser->id)->get();

        self::assertCount(count(ConsentDocument::cases()), $acceptances);
        $acceptances->each(static fn (ConsentAcceptance $acceptance) => self::assertSame(
            ConsentSource::ANONYMOUS,
            $acceptance->source,
        ));

        $this->withToken($response->json('token'));

        $this->getJson('api/data')->assertOk()->assertJsonPath('current_user.is_anonymous', true);
    }}