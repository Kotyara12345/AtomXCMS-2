<?php
/*---------------------------------------------\
|											   |
| @Author:       Andrey Brykin (Drunya)        |
| @Version:      1.1                           |
| @Project:      CMS                           |
| @Package       AtomX CMS                     |
| @subpackege    NewsCategories Entity         |
| @copyright     ©Andrey Brykin 2010-2014      |
| @last mod      2014/05/16                    |
|----------------------------------------------|
|											   |
| any partial or not partial extension         |
| CMS AtomX,without the consent of the         |
| author, is illegal                           |
|----------------------------------------------|
| Любое распространение                        |
| CMS AtomX или ее частей,                     |
| без согласия автора, является не законным    |
\---------------------------------------------*/


require_once __DIR__ . '/MaterialCategories.php';

/**
 *
 */
#[\AllowDynamicProperties]
class NewsCategoriesEntity extends MaterialCategoriesEntity
{
	protected function tableName()
	{
		return 'news_categories';
	}
}
