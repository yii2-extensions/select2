<!-- markdownlint-disable MD041 -->
<p align="center">
    <a href="https://github.com/yii2-extensions/select2" target="_blank">
        <picture>
            <source media="(prefers-color-scheme: dark)" srcset="https://www.yiiframework.com/image/design/logo/yii3_full_for_dark.svg">
            <source media="(prefers-color-scheme: light)" srcset="https://www.yiiframework.com/image/design/logo/yii3_full_for_light.svg">
            <img src="https://www.yiiframework.com/image/design/logo/yii3_full_for_light.svg" height="100" alt="Yii Framework">
        </picture>
    </a>
    <h1 align="center">Select2 widget</h1>
    <br>
</p>
<!-- markdownlint-enable MD041 -->

<p align="center">
    <a href="https://github.com/yii2-extensions/select2/actions/workflows/build.yml" target="_blank">
        <img src="https://img.shields.io/github/actions/workflow/status/yii2-extensions/select2/build.yml?style=for-the-badge&label=PHPUnit&logo=github" alt="PHPUnit">
    </a>
    <a href="https://codecov.io/github/yii2-extensions/select2" target="_blank">
        <img src="https://img.shields.io/codecov/c/github/yii2-extensions/select2.svg?style=for-the-badge&logo=codecov&logoColor=white&label=Coverage" alt="Coverage">
    </a>
    <a href="https://dashboard.stryker-mutator.io/reports/github.com/yii2-extensions/select2/main" target="_blank">
        <img src="https://img.shields.io/endpoint?style=for-the-badge&url=https%3A%2F%2Fbadge-api.stryker-mutator.io%2Fgithub.com%2Fyii2-extensions%2Fselect2%2Fmain" alt="Mutation Testing">
    </a>
    <a href="https://github.com/yii2-extensions/select2/actions/workflows/static.yml" target="_blank">
        <img src="https://img.shields.io/github/actions/workflow/status/yii2-extensions/select2/static.yml?style=for-the-badge&label=PHPStan&logo=github" alt="PHPStan">
    </a>
</p>

<p align="center">
    <strong>Searchable Select2 widgets for Yii2 forms</strong><br>
    <em>ActiveForm integration, multiple selections, tagging, and paginated AJAX searches</em>
</p>

## Quick start

### Installation

Configure Foxy native and the asset aliases in the
[installation guide](https://github.com/yii2-extensions/select2/blob/main/docs/installation.md), then install:

```shell
composer require --prefer-dist --prefer-stable php-forge/foxy:^0.4 yii2-extensions/select2:^0.2
```

### Usage

A shipment form: `country` comes from a fixed list, `city` is searched remotely in a `City` ActiveRecord with `id` and
`name`, and `tags` accepts free text.

```php
use yii\base\Model;

final class ShipmentForm extends Model
{
    public $country = '';
    public $city = '';
    public $tags = [];

    public function rules(): array
    {
        return [
            // Clearing a multiple select posts '' through Yii's hidden input, not an empty array.
            [
                'tags',
                'filter',
                'filter' => static fn ($value) => $value === '' ? [] : $value,
            ],
            [
                ['country', 'city'],
                'required',
            ],
            [
                'country',
                'in',
                'range' => ['mx', 'ca'],
            ],
            // A posted ID is user input, whatever the search endpoint returned: check it against the table.
            [
                'city',
                'exist',
                'targetClass' => City::class,
                'targetAttribute' => 'id',
            ],
            // Tags are free text, so every tag is validated. By default an empty tag, or a missing value in place of
            // the array, would skip the rule; `skipOnEmpty` is disabled at both levels.
            [
                'tags',
                'each',
                'rule' => ['string', 'min' => 1, 'max' => 30, 'skipOnEmpty' => false],
                'skipOnEmpty' => false,
            ],
        ];
    }
}
```

In a view with `$form` and `$model`:

```php
use yii\helpers\Url;
use yii\web\JsExpression;
use Yii2\Extensions\Select2\Select2;

// ActiveForm supplies the label, the error node and the validation classes; the widget adds no class of its own.
echo $form
    ->field($model, 'country')
    ->widget(
        Select2::class,
        [
            'items' => [
                'mx' => 'Mexico',
                'ca' => 'Canada',
            ],
            // The placeholder and the clear button need an empty option; `prompt` renders it.
            'options' => ['prompt' => ''],
            'clientOptions' => [
                'placeholder' => 'Choose a country',
                'allowClear' => true,
            ],
        ],
    );

// Remote search. Only the current city is rendered, when one is selected and valid: AJAX cannot recover the label
// of a stored ID.
$city = $model->city === null || $model->city === '' || $model->hasErrors('city')
    ? []
    : City::find()
        ->select('name')
        ->where(['id' => $model->city])
        ->indexBy('id')
        ->column();

echo $form
    ->field($model, 'city')
    ->widget(
        Select2::class,
        [
            'items' => $city,
            'options' => ['prompt' => ''],
            'clientOptions' => [
                'placeholder' => 'Search cities',
                'minimumInputLength' => 1,
                'ajax' => [
                    'url' => Url::to(['city/search']),
                    'dataType' => 'json',
                    'delay' => 250,
                    // A function-valued option needs JsExpression; a plain string stays a string.
                    'data' => new JsExpression(
                        'function (params) { return {q: params.term || "", page: params.page || 1}; }',
                    ),
                ],
            ],
            // Handlers run on the original select and are bound once, even when the widget is initialized again.
            'clientEvents' => ['select2:select' => 'function (event) { console.log(event.params.data.id); }'],
        ],
    );

// `multiple` posts an array and `tags` lets the user add values. Only tags that passed validation are redisplayed,
// as options and as the selection, so a malformed submission never reaches the renderer.
$tags = $model->hasErrors('tags') ? [] : $model->tags;

echo $form
    ->field($model, 'tags')
    ->widget(
        Select2::class,
        [
            'items' => array_combine($tags, $tags),
            'options' => [
                'multiple' => true,
                'value' => $tags,
            ],
            'clientOptions' => [
                'tags' => true,
                'maximumSelectionLength' => 5,
            ],
        ],
    );
```

Each widget initializes through the `yiiSelect2` jQuery plugin, which also mirrors labels, hints and `aria-invalid` on
the visible selection. Clean up before replacing a Pjax fragment or removing a field:

```javascript
// Removes the Select2 instance, the handlers bound by the widget and its attribute observer.
jQuery(document.getElementById("shipmentform-city")).yiiSelect2("destroy");
```

The [AJAX guide](https://github.com/yii2-extensions/select2/blob/main/docs/remote-data.md#search-endpoint) has the
search endpoint and its JSON shape. The
[Configuration Guide](https://github.com/yii2-extensions/select2/blob/main/docs/configuration.md) covers standalone
widgets, manual initialization and focus on invalid fields, and the
[Installation Guide](https://github.com/yii2-extensions/select2/blob/main/docs/installation.md#bootstrap-5) the optional
`bootstrap-5` and `bootstrap-6` themes.

The widget uses [Select2 4.0](https://select2.org/) and requires jQuery. Foxy installs published assets without a
Node.js build. See the installation guide for the
[Yii 22 client-validation adapter](https://github.com/yii2-extensions/select2/blob/main/docs/installation.md#yii-22) and
[frontend compatibility](https://github.com/yii2-extensions/select2/blob/main/docs/installation.md#select2-and-jquery-compatibility).

## Documentation

Practical guides and usage examples for Select2 widgets, forms, and remote searches.

- 📚 [Installation Guide](https://github.com/yii2-extensions/select2/blob/main/docs/installation.md): native assets and
  optional Bootstrap 5 and 6 themes.
- ⚙️ [Configuration Guide](https://github.com/yii2-extensions/select2/blob/main/docs/configuration.md): models,
  ActiveForm, accessibility, events, and lifecycle.
- 💡 [Usage Examples](https://github.com/yii2-extensions/select2/blob/main/docs/examples.md)
- 🔄 [Upgrade Guide](UPGRADE.md)
- 🧪 [Testing Guide](https://github.com/yii2-extensions/select2/blob/main/docs/testing.md)
- 🌐 [AJAX Searches and Pagination](https://github.com/yii2-extensions/select2/blob/main/docs/remote-data.md)

The guides and the [API reference](https://yii2-framework.github.io/docs/extensions/select2/reference/) generated from
the PHPDoc in `src/` are published at <https://yii2-framework.github.io/docs/extensions/select2/>.

## AI assistance

AI agents: read the [documentation index](https://yii2-framework.github.io/docs/llms.txt) and fetch the Markdown version
of a page by appending `index.md` to its URL. The
[AI agents guide](https://yii2-framework.github.io/docs/project/ai-agents/) covers skill installation, client setup and
verification.

- 🤖 [`yii2-select2` skill](https://github.com/yii2-extensions/select2/blob/main/docs/agents.md): Select2 widget
  installation with Foxy assets, ActiveForm validation of selections and tags, remote data, events, themes and
  repeatable lifecycle cleanup.
- 🧭 [`yii2-framework` skill](https://yii2-framework.github.io/docs/guide/skills/yii2-framework/): Yii 22.0 application
  conventions.

The hosted documentation covers Yii 22.0. If it does not match the installed revision or is unavailable, use the
[repository guides](#documentation), the [skill source](skills/yii2-select2/SKILL.md), the source PHPDoc and the
[changelog](CHANGELOG.md).

## Package information

[![PHP](https://img.shields.io/badge/%3E%3D8.3-777BB4.svg?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/releases/8.3/en.php)
[![Yii 2.0.55+](https://img.shields.io/badge/%3E%3D2.0.55-0073AA.svg?style=for-the-badge&logo=yii&logoColor=white)](https://github.com/yiisoft/yii2/releases/tag/2.0.55)
[![Yii 22.0.x](https://img.shields.io/badge/22.0.x-0073AA.svg?style=for-the-badge&logo=yii&logoColor=white)](https://github.com/yiisoft/yii2/tree/22.0)
[![Latest Stable Version](https://img.shields.io/packagist/v/yii2-extensions/select2.svg?style=for-the-badge&logo=packagist&logoColor=white&label=Stable)](https://packagist.org/packages/yii2-extensions/select2)
[![Total Downloads](https://img.shields.io/packagist/dt/yii2-extensions/select2.svg?style=for-the-badge&logo=composer&logoColor=white&label=Downloads)](https://packagist.org/packages/yii2-extensions/select2)

## Project status

[![PHPStan Level Max](https://img.shields.io/badge/PHPStan-Level%20Max-4F5D95.svg?style=for-the-badge&logo=github&logoColor=white)](https://github.com/yii2-extensions/select2/actions/workflows/static.yml)
[![Quality](https://img.shields.io/github/actions/workflow/status/yii2-extensions/select2/quality.yml?style=for-the-badge&label=Quality&logo=github)](https://github.com/yii2-extensions/select2/actions/workflows/quality.yml)
[![ECS](https://img.shields.io/github/actions/workflow/status/yii2-extensions/select2/ecs.yml?style=for-the-badge&label=ECS&logo=github)](https://github.com/yii2-extensions/select2/actions/workflows/ecs.yml)

## Security

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/yii2-extensions/select2/badge?style=for-the-badge)](https://scorecard.dev/viewer/?uri=github.com/yii2-extensions/select2)
[![Zizmor](https://img.shields.io/github/actions/workflow/status/yii2-extensions/select2/security.yml?style=for-the-badge&label=Zizmor&logo=github)](https://github.com/yii2-extensions/select2/actions/workflows/security.yml)

## Built with AI

[![Built with Claude Code](https://img.shields.io/badge/Built%20with-Claude%20Code-D97757.svg?style=for-the-badge&logo=claude&logoColor=white)](https://claude.com/claude-code)
[![Built with Codex](https://img.shields.io/badge/Built%20with-Codex-10A37F.svg?style=for-the-badge&logo=openaigym&logoColor=white)](https://openai.com/codex)
[![Reviewed by CodeRabbit](https://img.shields.io/badge/Reviewed%20by-CodeRabbit-FF570A.svg?style=for-the-badge&logo=coderabbit&logoColor=white)](https://www.coderabbit.ai)

## Our social networks

[![Follow on X](https://img.shields.io/badge/-Follow%20on%20X-1DA1F2.svg?style=for-the-badge&logo=x&logoColor=white&labelColor=000000)](https://x.com/Terabytesoftw)
[![Follow on Facebook](https://img.shields.io/badge/-Follow%20on%20Facebook-1877F2.svg?style=for-the-badge&logo=facebook&logoColor=white&labelColor=000000)](https://www.facebook.com/wilmer.arambula.9)
[![Join our Subreddit](https://img.shields.io/badge/-Join%20our%20Subreddit-FF4500.svg?style=for-the-badge&logo=reddit&logoColor=white&labelColor=000000)](https://www.reddit.com/r/Yii2/)
[![Join on Telegram](https://img.shields.io/badge/-Join%20on%20Telegram-26A5E4.svg?style=for-the-badge&logo=telegram&logoColor=white&labelColor=000000)](https://t.me/yii_framework_in_english)

## Credits

Original project: [`yii-cms/yii2-select2`](https://github.com/yii-cms/yii2-select2) by the Yii CMS contributors.

## License

[![License](https://img.shields.io/badge/License-BSD--3--Clause-brightgreen.svg?style=for-the-badge&logo=opensourceinitiative&logoColor=white&labelColor=555555)](LICENSE)
