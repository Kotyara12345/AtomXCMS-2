<?php
/*---------------------------------------------\
|											   |
| @Author:       Andrey Brykin (Drunya)        |
| @Version:      1.2                           |
| @Project:      CMS                           |
| @Package       AtomX CMS                     |
| @subpackege    NewsAddContent Entity         |
| @copyright     ©Andrey Brykin 2010-2013      |
| @last mod      2013/04/03                    |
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

require_once __DIR__ . '/MaterialAddContent.php';


/**
 *
 */
#[\AllowDynamicProperties]
class NewsAddContentEntity extends MaterialAddContentEntity
{
	protected function tableName()
	{
		return 'news_add_content';
	}
}
