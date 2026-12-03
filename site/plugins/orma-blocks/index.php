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

$findArchiveGridBlock = static function ($site, $targetParent = null) {
	$fallbackBlock = null;

	foreach ($site->index() as $p) {
		if ($p->layout()->isEmpty()) {
			continue;
		}
		foreach ($p->layout()->toLayouts() as $layout) {
			foreach ($layout->columns() as $column) {
				foreach ($column->blocks()->filterBy('type', 'orma-archive-grid') as $block) {
					if ($fallbackBlock === null) {
						$fallbackBlock = $block;
					}
					if ($targetParent !== null) {
						$src = $block->content()->get('source')->toPage();
						if ($src && $src->id() === $targetParent->id()) {
							return $block;
						}
					} else {
						return $block;
					}
				}
			}
		}
	}

	return $fallbackBlock;
};

$toOptionMap = static function (array $items): array {
	$map = [];
	foreach ($items as $item) {
		$val = trim((string)$item);
		if ($val !== '') {
			$map[$val] = $val;
		}
	}
	return $map;
};

$extractOptions = static function ($block, string $type) use ($toOptionMap): array {
	if ($type === 'aa') {
		$items = ($block && $block->aa()->isNotEmpty())
			? $block->aa()->split(',')
			: ['2025/2026', '2026/2027'];
		return $toOptionMap($items);
	}
	if ($type === 'anno') {
		$items = ($block && $block->anno()->isNotEmpty())
			? $block->anno()->split(',')
			: ['Primo', 'Secondo', 'Terzo'];
		return $toOptionMap($items);
	}
	if ($type === 'sezione') {
		$items = ($block && $block->sezione()->isNotEmpty())
			? $block->sezione()->split(',')
			: ['A', 'B'];
		return $toOptionMap($items);
	}

	$items = [];
	if ($block) {
		foreach (['corsi_primo', 'corsi_secondo', 'corsi_terzo'] as $fieldName) {
			$field = $block->content()->get($fieldName);
			if ($field->isNotEmpty()) {
				foreach ($field->toStructure() as $row) {
					$title = trim($row->title()->value());
					if ($title !== '') {
						$items[] = $title;
					}
				}
			}
		}
	}
	if (empty($items)) {
		$items = [
			'Geometria per il Design',
			'Laboratorio di design della comunicazione 1',
			'Laboratorio di design del prodotto 1',
			'Laboratorio di disegno per il progetto',
			'Modellistica per il design',
			'Rappresentazione digitale 2d',
			'Rappresentazione digitale 3d',
			'Laboratorio di design della comunicazione 2',
			'Laboratorio di design del prodotto 2',
			'Laboratorio di video e multimedia',
			'Laboratorio web design e multimedia',
			'Tecnologia dei materiali per il design',
			'Laboratorio di design della comunicazione 3',
			'Laboratorio di design della comunicazione 4',
			'Laboratorio di design del prodotto 3',
			'Laboratorio di design del prodotto 4',
		];
	}
	return $toOptionMap($items);
};

Kirby::plugin('orma/blocks', [
	'fields' => [
		'orma-navigator-preview' => OrmaNavigatorPreviewField::class,
	],
	'pageMethods' => [
		'archiveAaOptions' => function () use ($findArchiveGridBlock, $extractOptions): array {
			return $extractOptions($findArchiveGridBlock($this->site(), $this->parent()), 'aa');
		},
		'archiveAnnoOptions' => function () use ($findArchiveGridBlock, $extractOptions): array {
			return $extractOptions($findArchiveGridBlock($this->site(), $this->parent()), 'anno');
		},
		'archiveSezioneOptions' => function () use ($findArchiveGridBlock, $extractOptions): array {
			return $extractOptions($findArchiveGridBlock($this->site(), $this->parent()), 'sezione');
		},
		'archiveCorsoOptions' => function () use ($findArchiveGridBlock, $extractOptions): array {
			return $extractOptions($findArchiveGridBlock($this->site(), $this->parent()), 'corso');
		},
	],
	'siteMethods' => [
		'archiveAaOptions' => function () use ($findArchiveGridBlock, $extractOptions): array {
			return $extractOptions($findArchiveGridBlock($this), 'aa');
		},
		'archiveAnnoOptions' => function () use ($findArchiveGridBlock, $extractOptions): array {
			return $extractOptions($findArchiveGridBlock($this), 'anno');
		},
		'archiveSezioneOptions' => function () use ($findArchiveGridBlock, $extractOptions): array {
			return $extractOptions($findArchiveGridBlock($this), 'sezione');
		},
		'archiveCorsoOptions' => function () use ($findArchiveGridBlock, $extractOptions): array {
			return $extractOptions($findArchiveGridBlock($this), 'corso');
		},
	],
]);
