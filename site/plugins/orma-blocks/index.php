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

$findArchiveGridBlock = static function ($site) {
	$candidates = [];
	if ($archive = $site->find('archivio')) {
		$candidates[] = $archive;
	}
	foreach ($site->index() as $p) {
		if ($p->uid() !== 'archivio') {
			$candidates[] = $p;
		}
	}

	foreach ($candidates as $page) {
		if ($page->layout()->isEmpty()) {
			continue;
		}
		foreach ($page->layout()->toLayouts() as $layout) {
			foreach ($layout->columns() as $column) {
				$block = $column->blocks()->findBy('type', 'orma-archive-grid');
				if ($block) {
					return $block;
				}
			}
		}
	}

	return null;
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

Kirby::plugin('orma/blocks', [
	'fields' => [
		'orma-navigator-preview' => OrmaNavigatorPreviewField::class,
	],
	'siteMethods' => [
		'archiveAaOptions' => function () use ($findArchiveGridBlock, $toOptionMap): array {
			$block = $findArchiveGridBlock($this);
			$items = ($block && $block->aa()->isNotEmpty())
				? $block->aa()->split(',')
				: ['2025/2026', '2026/2027'];
			return $toOptionMap($items);
		},
		'archiveAnnoOptions' => function () use ($findArchiveGridBlock, $toOptionMap): array {
			$block = $findArchiveGridBlock($this);
			$items = ($block && $block->anno()->isNotEmpty())
				? $block->anno()->split(',')
				: ['Primo', 'Secondo', 'Terzo'];
			return $toOptionMap($items);
		},
		'archiveSezioneOptions' => function () use ($findArchiveGridBlock, $toOptionMap): array {
			$block = $findArchiveGridBlock($this);
			$items = ($block && $block->sezione()->isNotEmpty())
				? $block->sezione()->split(',')
				: ['A', 'B'];
			return $toOptionMap($items);
		},
		'archiveCorsoOptions' => function () use ($findArchiveGridBlock, $toOptionMap): array {
			$block = $findArchiveGridBlock($this);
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
		},
	],
]);
