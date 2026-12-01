
use Illuminate\Validation\Rules\Distinct;

class EmbeddedPagesSettingGroup implements SettingGroup
{

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            'pages' => [Rule::present(), Rule::array()],
            'pages.*.title' => [Rule::required(), Rule::string()->max(100)],
            'pages.*.slug' => [
                Rule::required(),
                Rule::string()->max(100),
                Rule::regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/'),
                (new Distinct())->ignoreCase(),
            ],
            'pages.*.embed_url' => [Rule::nullable(), Rule::url()->protocols(['http', 'https'])],
            'pages.*.back_url' => [Rule::nullable(), Rule::url()->protocols(['http', 'https'])],
        ];
    }}