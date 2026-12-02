<?php

use Kirby\Form\Field\DisplayField;

class OrmaNavigatorPreviewField extends DisplayField
{
	public function props(): array
	{
		$model = $this->model();
		$enabled = true;
		$separator = '>';

		if ($model !== null) {
			if ($model->navigatorEnabled()->isNotEmpty()) {
				$enabled = $model->navigatorEnabled()->toBool();
			}
			if ($model->navigatorSeparator()->isNotEmpty()) {
				$separator = $model->navigatorSeparator()->value();
			}
		}

		return [
			...parent::props(),
			'enabled'   => $enabled,
			'separator' => $separator,
		];
	}
}

Kirby::plugin('orma/blocks', [
	'fields' => [
		'orma-navigator-preview' => OrmaNavigatorPreviewField::class,
	],
]);
