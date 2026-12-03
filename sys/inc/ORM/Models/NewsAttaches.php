<?php
/*---------------------------------------------\
|											   |
| @Author:       Andrey Brykin (Drunya)        |
| @Version:      1.0                           |
| @Project:      CMS                           |
| @Package       AtomX CMS                     |
| @subpackege    NewsAttaches Model            |
| @copyright     ©Andrey Brykin 2010-2012      |
| @last mod      2012/03/01                    |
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

require_once __DIR__ . '/MaterialAttaches.php';


/**
 *
 */
#[\AllowDynamicProperties]
class NewsAttachesModel extends MaterialAttachesModel
{
	
    public $Table = 'news_attaches';
}
