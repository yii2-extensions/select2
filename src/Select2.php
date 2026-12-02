<?php

declare(strict_types=1);

namespace Yii2\Extensions\Select2;

use Yii;
use yii\base\InvalidConfigException;
use yii\base\Model;
use yii\helpers\{Html, Json};
use yii\web\JsExpression;
use yii\widgets\InputWidget;
use Yii2\Extensions\Select2\Themes\{Select2BS5ThemeAsset, Select2BS6ThemeAsset};

use function array_map;
use function implode;
use function is_string;
use function str_replace;

/**
 * Renders a Select2 dropdown bound to a model attribute or a named input.
 */
class Select2 extends InputWidget
{
    /**
     * Theme asset bundles registered for the matching `clientOptions['theme']` value.
     */
    private const array THEME_ASSETS = [
        'bootstrap-5' => Select2BS5ThemeAsset::class,
        'bootstrap-6' => Select2BS6ThemeAsset::class,
    ];

    /**
     * @var array<array-key, mixed> Items accepted by {@see Html::dropDownList()}, including optgroups.
     */
    public array $items = [];
    /**
     * @var array<string, mixed>|false Select2 options, or `false` to skip automatic initialization. `width` defaults
     * to `100%` and `language` to the application language; the `bootstrap-5` and `bootstrap-6` themes register
     * their stylesheets.
     * @see https://select2.org/configuration/options-api/
     */
    public array|false $clientOptions = [];
    /**
     * @var array<string, string|JsExpression> JavaScript handlers bound to the original select, keyed by event names.
     */
    public array $clientEvents = [];

    /**
     * Renders the dropdown list and registers the Select2 client script.
     *
     * @throws InvalidConfigException if the `id` option is missing, or if no model is bound and {@see $name} is `null`.
     *
     * @return string Rendered `<select>` element HTML.
     */
    public function run(): string
    {
        $id = $this->options['id']
            ?? throw new InvalidConfigException(
                "The 'id' option must be set before the client script is registered.",
            );

        $html = $this->hasModel()
            ? Html::activeDropDownList(
                $this->model,
                $this->attribute,
                $this->items,
                $this->options,
            )
            : Html::dropDownList(
                $this->name
                    ?? throw new InvalidConfigException(
                        "Either 'name', or 'model' and 'attribute' properties must be specified.",
                    ),
                $this->value,
                $this->items,
                $this->options,
            );

        $this->registerClientScript($id);

        return $html;
    }

    /**
     * Returns whether the widget is bound to a model attribute rather than a named input.
     *
     * @return bool Whether both {@see $model} and {@see $attribute} are set.
     *
     * @phpstan-assert-if-true Model $this->model
     * @phpstan-assert-if-true string $this->attribute
     */
    protected function hasModel()
    {
        return parent::hasModel();
    }

    /**
     * Registers the plugin assets, the selected theme, and one `yiiSelect2` initialization call.
     *
     * @param mixed $id Element ID of the rendered `<select>`, taken from the `id` option.
     */
    private function registerClientScript(mixed $id): void
    {
        $view = $this->getView();

        Select2WidgetAsset::register($view);

        if ($this->clientOptions === false) {
            return;
        }

        $options = $this->clientOptions;

        $options['language'] ??= str_replace('_', '-', Yii::$app->language);

        $options['width'] ??= '100%';
        $theme = $options['theme'] ?? null;

        if (is_string($theme) && isset(self::THEME_ASSETS[$theme])) {
            self::THEME_ASSETS[$theme]::register($view);
        }

        $arguments = [Json::htmlEncode($options)];

        if ($this->clientEvents !== []) {
            $arguments[] = Json::htmlEncode(
                array_map(
                    static fn (mixed $handler): mixed => is_string($handler)
                        ? new JsExpression($handler)
                        : $handler,
                    $this->clientEvents,
                ),
            );
        }

        $id = Json::htmlEncode($id);

        $view->registerJs(
            "jQuery(document.getElementById($id)).yiiSelect2(" . implode(', ', $arguments) . ');',
        );
    }
}
