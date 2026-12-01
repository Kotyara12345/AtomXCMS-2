<?php
/*---------------------------------------------\
|											   |
| @Author:       Andrey Brykin (Drunya)        |
| @Email:        drunyacoder@gmail.com         |
| @Site:         http://atomx.net              |
| @Version:      2.1.1                         |
| @Project:      CMS                           |
| @Package       AtomX CMS                     |
| @Subpackege    Stat Module                   |
| @Copyright     ©Andrey Brykin                |
| @Last mod      2014/06/26                    |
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



/**
 *
 */
Class StatModule extends Module {

	public function __construct($params)
	{
		parent::__construct($params);
		
		// multiple sections support can be switched off in the module settings
		$this->useBoundCategories = $this->useBoundCategories
			&& atm_use_multicategories($this->module);
	}

	/**
	* @module_title  title of module
	*/
	public $module_title = 'Статьи';
	/**
	* @template  layout for module
	*/
	public $template = 'stat';
	/**
	* @module module indentifier
	*/
	public $module = 'stat';
	
	/**
	* materials can be attached to several categories at once
	*/
	protected $useBoundCategories = true;
	
	public $premoder_types = array('rejected', 'confirmed');
	


	/**
	 * Default NewsModule action
	 */
	public function index($tag = null)
    {
		//turn access
		$this->ACL->turn(array($this->module, 'view_list'));
		
		
		//формируем блок со списком  разделов
		$this->_getCatsTree();
		
		
		if ($this->cached && $this->Cache->check($this->cacheKey)) {
			$source = $this->Cache->read($this->cacheKey);
			return $this->_view($source);
		}
	
	
		
		$where = array();
		// we need to know whether to show hidden
		$where[] = $this->_getDeniSectionsCond();
		if (!$this->ACL->turn(array('other', 'can_see_hidden'), false)) {
			$where['available'] = '1';
		}
		if (!$this->ACL->turn(array('other', 'can_premoder'), false)) {
			$where['premoder'] = 'confirmed';
		}
		if (!empty($tag)) {
			$tag = $this->Register['DB']->escape($tag);
			$where[] = "CONCAT(',', `tags`, ',') LIKE '%,{$tag},%'";
		}
		
		

		$total = $this->Model->getTotal(array('cond' => $where));
		list ($pages, $page) = pagination($total, Config::read('per_page', $this->module), '/' . $this->module . '/');
		$this->Register['pages'] = $pages;
		$this->Register['page'] = $page;
		$this->addToPageMetaContext('page', $page);


		
		$navi = array();
		$navi['add_link'] = ($this->ACL->turn(array($this->module, 'add_materials'), false)) 
			? get_link(__('Add material'), '/' . $this->module . '/add_form/') : '';
		$navi['navigation'] = $this->_buildBreadCrumbs();
		$navi['pagination'] = $pages;
		$navi['meta'] = __('Total materials') . $total;
		$this->_globalize($navi);


		if($total <= 0) {
			$html = __('Materials not found');
			return $this->_view($html);
		}

		
		$this->Model->bindModel('attaches');
		$this->Model->bindModel('author');
		$this->Model->bindModel('category');
        $params = array(
            'page' => $page,
            'limit' => $this->Register['Config']->read('per_page', $this->module),
            'order' => $this->Model->getOrderParam(),
        );
		$records = $this->Model->getCollection($where, $params);


		if (is_object($this->AddFields) && count($records) > 0) {
			$records = $this->AddFields->mergeRecords($records);
		}

		
		// create markers
		foreach ($records as $result) {
			$this->Register['current_vars'] = $result;
			$markers = array();
			
			
			$markers['moder_panel'] = $this->_getAdminBar($result);
			$entry_url = entryUrl($result, $this->module);
			$markers['entry_url'] = $entry_url;
			

			// Cut announce
			$markers['announce'] = $this->Textarier->getAnnounce(
				$result->getMain(),
				$result,
				$this->Register['Config']->read('announce_lenght', $this->module));

			
			$markers['category_url'] = get_url('/' . $this->module . '/category/' . $result->getCategory_id());
			$markers['profile_url'] = getProfileUrl($result->getAuthor()->getId());
			if ($result->getTags()) $result->setTags(explode(',', $result->getTags()));


			//set users_id that are on this page
			$this->setCacheTag(array(
				'user_id_' . $result->getAuthor()->getId(),
				'record_id_' . $result->getId(),
			));
		

			$result->setAdd_markers($markers);
		}
		
		
		// links to all categories of every material
		$this->_setCategoriesLinksMarker($records);
		
		
		$source = $this->render('list.html', array('entities' => $records));
		
		
		//write int cache
		if ($this->cached)
			$this->Cache->write($source, $this->cacheKey, $this->cacheTags);
		
	
		return $this->_view($source);
	}



	/**
	 * Show materials in category. Category ID must be integer and not null.
	 */
	public function category($id = null)
    {
		//turn access
		$this->ACL->turn(array($this->module, 'view_list'));
		$id = intval($id);
		if (empty($id) || $id < 1) redirect('/');

		
		$SectionsModel = $this->Register['ModManager']->getModelInstance($this->module . 'Categories');
		$category = $SectionsModel->getById($id);
		if (!$category)
			return $this->showInfoMessage(__('Can not find category'), '/' . $this->module . '/');
		if (!$this->ACL->checkCategoryAccess($category->getNo_access())) 
			return $this->showInfoMessage(__('Permission denied'), '/' . $this->module . '/');
		

        Plugins::intercept('view_category', $category);
        $this->addToPageMetaContext('category_title', h($category->getTitle()));
		
		
		//формируем блок со списком  разделов
		$this->_getCatsTree($id);
		
		
		if ($this->cached && $this->Cache->check($this->cacheKey)) {
			$source = $this->Cache->read($this->cacheKey);
			return $this->_view($source);
		}
	
		
		$where = array();
		$where[] = $this->_getDeniSectionsCond($id);
		if (!$this->ACL->turn(array('other', 'can_see_hidden'), false)) {
			$where['available'] = '1';
		}
		if (!$this->ACL->turn(array('other', 'can_premoder'), false)) {
			$where['premoder'] = 'confirmed';
		}
		

		$total = $this->Model->getTotal(array('cond' => $where));
		list ($pages, $page) = pagination(
			$total, 
			Config::read('per_page', $this->module), 
			$this->getModuleURL('/category/' . $id . '/')
		);
		$this->Register['pages'] = $pages;
		$this->Register['page'] = $page;
        $this->addToPageMetaContext('page', $page);


		
		$navi = array();
		$navi['add_link'] = ($this->ACL->turn(array($this->module, 'add_materials'), false)) 
			? get_link(__('Add material'), '/' . $this->module . '/add_form/') : '';
		$navi['navigation'] = $this->_buildBreadCrumbs($id);
		$navi['pagination'] = $pages;
		$navi['meta'] = __('Count material in cat') . $total;
		$navi['category_name'] = h($category->getTitle());
		$this->_globalize($navi);


		if($total <= 0) {
			$html = __('Materials not found');
			return $this->_view($html);
		}


		$this->Model->bindModel('attaches');
		$this->Model->bindModel('author');
		$this->Model->bindModel('category');
        $params = array(
            'page' => $page,
            'limit' => Config::read('per_page', $this->module),
            'order' => $this->Model->getOrderParam(),
        );
		$records = $this->Model->getCollection($where, $params);


		if (is_object($this->AddFields) && count($records) > 0) {
			$records = $this->AddFields->mergeRecords($records);
		}


		// create markers
		foreach ($records as $result) {
			$this->Register['current_vars'] = $result;
			$markers = array();
			
			
			$markers['moder_panel'] = $this->_getAdminBar($result);
			$entry_url = entryUrl($result, $this->module);
			$markers['entry_url'] = $entry_url;
			
			
			$markers['announce'] = $this->Textarier->getAnnounce(
				$result->getMain(), 
				$result,
				$this->Register['Config']->read('announce_lenght', $this->module));

			
			$markers['category_url'] = get_url('/' . $this->module . '/category/' . $result->getCategory_id());
			$markers['profile_url'] = getProfileUrl($result->getAuthor()->getId());
			if ($result->getTags()) $result->setTags(explode(',', $result->getTags()));


			//set users_id that are on this page
			$this->setCacheTag(array(
				'user_id_' . $result->getAuthor()->getId(),
				'record_id_' . $result->getId(),
			));
		

			$result->setAdd_markers($markers);
		}
		
		
		// links to all categories of every material
		$this->_setCategoriesLinksMarker($records);
		
		
		$source = $this->render('list.html', array('entities' => $records));
		
		
		//write int cache
		if ($this->cached)
			$this->Cache->write($source, $this->cacheKey, $this->cacheTags);
		
	
		return $this->_view($source);
	}



	/**
     * @param null|int $id
     */
	public function view ($id = null)
    {
		//turn access
		$this->ACL->turn(array($this->module, 'view_materials'));
		$id = intval($id);
		if (empty($id) || $id < 1) redirect('/');

		
		$this->Model->bindModel('attaches');
		$this->Model->bindModel('author');
		$this->Model->bindModel('category');
		$entity = $this->Model->getById($id);

		
		if (empty($entity)) $this->Parser->showHttpError();
		if ($entity->getAvailable() == 0 && !$this->ACL->turn(array('other', 'can_see_hidden'), false)) 
			return $this->showInfoMessage(__('Permission denied'), '/' . $this->module . '/');
		
		// the material can be attached to several categories:
		// it stays visible while at least one of them is accessible
		$entityCategories = $this->_getEntityCategories($entity);
		$canView = false;
		foreach ($entityCategories as $entityCategory) {
			if ($this->ACL->checkCategoryAccess($entityCategory->getNo_access())) {
				$canView = true;
				break;
			}
		}
		if (!$canView)
			return $this->showInfoMessage(__('Permission denied'), '/' . $this->module . '/');
			
			
		if (!$this->ACL->turn(array('other', 'can_premoder'), false) && in_array($entity->getPremoder(), array('rejected', 'nochecked'))) {
			return $this->showInfoMessage(__('Permission denied'), '/' . $this->module . '/');
		}

        Plugins::intercept('view_category', $entity->getCategory());

		
		// Some gemor with add fields
		if (is_object($this->AddFields)) {
			$entity = $this->AddFields->mergeRecords(array($entity));
			$entity = $entity[0];
		}
		
		
		
		$max_attaches = $this->Register['Config']->read('max_attaches', $this->module);
		if (empty($max_attaches) || !is_numeric($max_attaches)) $max_attaches = 5;
		
		
		//category block
		$this->_getCatsTree($entity->getCategory()->getId());
		/* COMMENT BLOCK */
		if (Config::read('comment_active', $this->module) == 1 
		&& $this->ACL->turn(array($this->module, 'view_comments'), false) 
		&& $entity->getCommented() == 1) {
			if ($this->ACL->turn(array($this->module, 'add_comments'), false)) 
				$this->comments_form  = $this->_add_comment_form($id);
			$this->comments  = $this->_get_comments($entity);
		}


        $this->addToPageMetaContext('category_title', h($entity->getCategory()->getTitle()));
        $this->addToPageMetaContext('entity_title', h($entity->getTitle()));
		$tags = $entity->getTags();
		$description = $entity->getDescription();
		if (!empty($tags)) $this->page_meta_keywords = h($tags);
		if (!empty($description)) $this->page_meta_description = h($description);
		
		$navi = array();
		$navi['module_url'] = get_url('/' . $this->module . '/');
		$navi['category_url'] = get_url('/' . $this->module . '/category/' . $entity->getCategory()->getId());
		$navi['category_name'] = h($entity->getCategory()->getTitle());
		$navi['navigation'] = $this->_buildBreadCrumbs($entity->getCategory()->getId());
		$navi['navigation'] .= __('Separator') . h($entity->getTitle());
		$this->_globalize($navi);
		
		
		$markers = array();
		$markers['moder_panel'] = $this->_getAdminBar($entity);
		$markers['profile_url'] = getProfileUrl($entity->getAuthor()->getId());
		
		
		$entry_url = entryUrl($entity, $this->module);
		$markers['entry_url'] = $entry_url;
		$markers['main_text'] = $this->Textarier->parseBBCodes($entity->getMain(), $entity);
		// links to all categories of the material
		$markers['categories_links'] = $this->_buildCategoriesLinks($entityCategories);

		
		$entity->setAdd_markers($markers);
		if ($entity->getTags()) $entity->setTags(explode(',', $entity->getTags()));
		
		
		$source = $this->render('material.html', array('entity' => $entity));
		
		
		$entity->setViews($entity->getViews() + 1);
		$entity->save();
		$this->DB->cleanSqlCache();
		
		return $this->_view($source);
	}


	/**
	 * Show materials by user. User ID must be integer and not null.
	 */
	public function user($id = null) 
	{
		//turn access
		$this->ACL->turn(array($this->module, 'view_list'));
		$id = intval($id);
		if ($id < 1)
		return $this->showInfoMessage(__('Can not find user'), $this->getModuleURL());


		$usersModel = $this->Register['ModManager']->getModelInstance('Users');
		$user = $usersModel->getById($id);
		if (!$user)
			return $this->showInfoMessage(__('Can not find user'), $this->getModuleURL());

		//формируем блок со списком разделов
		$this->_getCatsTree();


		if ($this->cached && $this->Cache->check($this->cacheKey)) {
			$source = $this->Cache->read($this->cacheKey);
			return $this->_view($source);
		}

		
		$where = array('author_id' => $id);
		// we need to know whether to show hidden
		$where[] = $this->_getDeniSectionsCond();
		if (!$this->ACL->turn(array('other', 'can_see_hidden'), false)) {
			$where['available'] = '1';
		}
		if (!$this->ACL->turn(array('other', 'can_premoder'), false)) {
			$where['premoder'] = 'confirmed';
		}


		$total = $this->Model->getTotal(array('cond' => $where));
		list ($pages, $page) = pagination($total, $this->Register['Config']->read('per_page', $this->module), $this->getModuleURL('user/' . $id));
		$this->Register['pages'] = $pages;
		$this->Register['page'] = $page;
        $this->addToPageMetaContext('page', $page);
        $this->addToPageMetaContext('entity_title', sprintf(__('User materials'), h($user->getName())));



		$navi = array();
		$navi['add_link'] = ($this->ACL->turn(array($this->module, 'add_materials'), false)) ? get_link(__('Add material'), $this->getModuleURL('add_form/')) : '';
		$navi['navigation'] = get_link(__('Home'), '/') . __('Separator')
		. get_link(h($this->module_title), $this->getModuleURL()) . __('Separator') . sprintf(__('User materials'), h($user->getName())) . '"';
		$navi['pagination'] = $pages;
		$navi['meta'] = __('Total materials') . $total;
		$navi['category_name'] = sprintf(__('User materials'), h($user->getName()));
		$this->_globalize($navi);


		if ($total <= 0) {
			$html = __('Materials not found');
			return $this->_view($html);
		}


		$this->Model->bindModel('author');
		$this->Model->bindModel('category');
        $params = array(
            'page' => $page,
            'limit' => $this->Register['Config']->read('per_page', $this->module),
            'order' => $this->Model->getOrderParam(),
        );
		$records = $this->Model->getCollection($where, $params);


		// create markers
		foreach ($records as $entity) {
			$this->Register['current_vars'] = $entity;
			$markers = array();


			$markers['moder_panel'] = $this->_getAdminBar($entity);
			$entry_url = entryUrl($entity, $this->module);
			$markers['entry_url'] = $entry_url;

	
			$markers['announce'] = $this->Textarier->getAnnounce(
				$entity->getMain(), 
				$entity,
				$this->Register['Config']->read('announce_lenght', $this->module));


			$markers['category_url'] = get_url($this->getModuleURL('category/' . $entity->getCategory_id()));
			$markers['profile_url'] = getProfileUrl($entity->getAuthor_id());


			//set users_id that are on this page
			$this->setCacheTag(array(
			'user_id_' . $entity->getAuthor_id(),
			'record_id_' . $entity->getId(),
			'category_id_' . $id,
			));


			$entity->setAdd_markers($markers);
		}


		// links to all categories of every material
		$this->_setCategoriesLinksMarker($records);


		$source = $this->render('list.html', array('entities' => $records));


		//write int cache
		if ($this->cached)
			$this->Cache->write($source, $this->cacheKey, $this->cacheTags);


		return $this->_view($source);
	}


	

	/**
	 *
	 */
	public function add_form ()
    {
		//turn access
		$this->ACL->turn(array($this->module, 'add_materials'));
		$writer_status = (!empty($_SESSION['user']['status'])) ? $_SESSION['user']['status'] : 0;
		
		
		// categories block
		$this->_getCatsTree();
		
		
		// Additional fields
		$markers = array();
		if (is_object($this->AddFields)) {
			$_addFields = $this->AddFields->getInputs(array(), true, $this->module);
			foreach($_addFields as $k => $field) {
				$markers[strtolower($k)] = $field;
			}
		}
		
		
		// categories the material is attached to in addition to the main one
		$extraCats = array();
		foreach (array('viewMessage', 'FpsForm') as $sessionKey) {
			if (isset($_SESSION[$sessionKey]) && array_key_exists('extra_cats', $_SESSION[$sessionKey])) {
				$extraCats = (array)$_SESSION[$sessionKey]['extra_cats'];
				break;
			}
		}
		
		
		$data = $this->Register['Validate']->getAndMergeFormPost($this->Register['action'], $markers);
        $data['preview'] = $this->Parser->getPreview($data['main_text']);
        $data['errors'] = $this->Register['Validate']->getErrors();
        if (isset($_SESSION['viewMessage'])) unset($_SESSION['viewMessage']);
        if (isset($_SESSION['FpsForm'])) unset($_SESSION['FpsForm']);

		
		$data['multicats_enabled'] = $this->useBoundCategories;
		
		$SectionsModel = $this->Register['ModManager']->getModelInstance($this->module . 'Categories');
		$sql = $SectionsModel->getCollection();
		if ($this->useBoundCategories) {
			$data['sections_selector'] = $this->_buildMultiSelector($sql, $extraCats);
			$data['cats_manage_url'] = $this->ACL->turn(array('panel', 'entry'), false)
				? get_url('/admin/category.php?mod=' . $this->module, false, false) : '';
		} else {
			$data['cats_selector'] = $this->_buildSelector($sql, ((!empty($data['cats_selector'])) ? $data['cats_selector'] : false));
		}
		
		
		//comments and hide
		$data['commented'] = (!empty($commented) || !isset($_POST['submitForm'])) ? 'checked="checked"' : '';
		if (!$this->ACL->turn(array($this->module, 'record_comments_management'), false)) $data['commented'] .= ' disabled="disabled"';
		$data['available'] = (!empty($available) || !isset($_POST['submitForm'])) ? 'checked="checked"' : '';
		if (!$this->ACL->turn(array($this->module, 'hide_material'), false)) $data['available'] .= ' disabled="disabled"';
		
		
		$data['action'] = get_url('/' . $this->module . '/add/');
		$data['max_attaches'] = $this->Register['Config']->read('max_attaches', $this->module);
		if (empty($data['max_attaches']) || !is_numeric($data['max_attaches'])) $data['max_attaches'] = 5;
			
			
		//navigation panel
		$navi = array();
		$navi['navigation'] = $this->_buildBreadCrumbs();
		$this->_globalize($navi);


		$source = $this->render('addform.html', array('context' => $data));
		return $this->_view($source);
	}


	
	/**
	 * 
	 * Validate data and create a new record into 
	 * Data Base. If an errors, redirect user to add form
	 * and show error message where speaks as not to admit 
	 * errors in the future
	 * 
	 */
	public function add()
    {
		//turn access
		$this->ACL->turn(array($this->module, 'add_materials'));

		// the first selected section becomes the main one
		if ($this->useBoundCategories) $this->_setMainCategoryFromSelection();

        $errors = $this->Register['Validate']->check($this->Register['action']);
        $form_fields = $this->Register['Validate']->getFormFields($this->Register['action']);


		// Check additional fields if an exists.
		// This must be doing after define $error variable.
		if (is_object($this->AddFields)) {
            try {
                $_addFields = $this->AddFields->checkFields();
            } catch (Exception $e) {
                $errors[] = $this->AddFields->getErrors();
            }
        }


		// Если пользователь хочет посмотреть на сообщение перед отправкой
		if ( isset( $_POST['viewMessage'] ) ) {
			$_SESSION['viewMessage'] = array_merge($form_fields, $_POST);
			redirect('/' . $this->module . '/add_form/');
		}
		
		// categories the material is attached to in addition to the main one
		$extra_cats = array();
		if (!empty($_POST['extra_cats']) && is_array($_POST['extra_cats'])) {
			foreach ($_POST['extra_cats'] as $extraCatId) {
				$extraCatId = intval($extraCatId);
				if ($extraCatId > 0) $extra_cats[$extraCatId] = $extraCatId;
			}
		}
		unset($extra_cats[intval($_POST['cats_selector'])]);
		
		$extra_cat_entities = array();
		$categoryModel = $this->Register['ModManager']->getModelInstance($this->module . 'Categories');
		if (!empty($_POST['cats_selector'])) {
			$cat = $categoryModel->getById($_POST['cats_selector']);
			if (empty($cat)) $errors[] = '<li>' . __('Can not find category') . '</li>'."\n";
		}
		foreach ($extra_cats as $extraCatId) {
			$extraCat = $categoryModel->getById($extraCatId);
			if ($extraCat) {
				$extra_cat_entities[$extraCatId] = $extraCat;
			} else {
				unset($extra_cats[$extraCatId]);
				$errors[] = '<li>' . __('Can not find category') . '</li>'."\n";
			}
		}


		// Errors
		if (!empty($errors)) {
			$_SESSION['FpsForm'] = array_merge($form_fields, $_POST);
			$_SESSION['FpsForm']['errors'] = $errors;
			redirect('/' . $this->module . '/add_form/');
		}
			
		// Защита от того, чтобы один пользователь не добавил
		// 100 материалов за одну минуту
		if ( isset( $_SESSION['unix_last_post'] ) and ( time()-$_SESSION['unix_last_post'] < 10 ) ) {
			return $this->showInfoMessage(__('Your message has been added'), '/' . $this->module . '/');
		}
		
		
		//remove cache
		$this->Register['Cache']->clean(CACHE_MATCHING_ANY_TAG, array('module_' . $this->module));
		$this->DB->cleanSqlCache();
		

		$post = $this->Register['Validate']->getAndMergeFormPost($this->Register['action'], array(), true);
		extract($post);
		
		
		// Auto tags generation
		if (empty($tags)) {
			$TagGen = new MetaTags;
			$tags = $TagGen->getTags($_POST['main_text']);
			$tags = (!empty($tags) && is_array($tags)) ? implode(',', array_keys($tags)) : '';
		}
		
		// Обрезаем переменные до длины, указанной в параметре maxlength тега input
		$commented = (!empty($_POST['commented'])) ? 1 : 0;
		$available = (!empty($_POST['available'])) ? 1 : 0;
		if (!$this->ACL->turn(array($this->module, 'record_comments_management'), false)) $commented = '1';
		if (!$this->ACL->turn(array($this->module, 'hide_material'), false)) $available = '1';
		

		$max_lenght = $this->Register['Config']->read('max_lenght', $this->module);
		$add = mb_substr($main_text, 0, $max_lenght);
		
		// show the material on the home page if at least one of its categories is shown there
		$view_on_home = (!empty($cat)) ? $cat->getView_on_home() : 0;
		foreach ($extra_cat_entities as $extraCat) {
			if ($extraCat->getView_on_home() == 1) {
				$view_on_home = 1;
				break;
			}
		}
		
		$res = array(
			'title'        => $title,
			'main'         => $add,
			'date'         => new Expr('NOW()'),
			'author_id'    => $_SESSION['user']['id'],
			'category_id'  => $cats_selector,
			'description'  => $description,
			'tags'         => $tags,
			'sourse'  	   => $sourse,
			'sourse_email' => $sourse_email,
			'sourse_site'  => $sourse_site,
			'commented'    => $commented,
			'available'    => $available,
			'view_on_home' => $view_on_home,
			'premoder' 	   => 'confirmed',
		);
		if ($this->ACL->turn(array($this->module, 'materials_require_premoder'), false)) {
			$res['premoder'] = 'nochecked';
		}
		
		$className = ucfirst($this->module) . 'Entity';
		$new = new $className($res);
		$last_id = $new->save();
		// Entity::save() returns the insert id but does not always assign it
		// to the entity itself; notifications need a non-empty material id.
		if ($last_id) $new->setId((int)$last_id);
		
		// additional categories of the material
		if (!empty($extra_cats)) $this->_saveBoundCategoryIds($last_id, $extra_cats);
		

		if (is_object($this->AddFields)) {
			$this->AddFields->save($last_id, $_addFields);
		}
		
		downloadAttaches($this->module, $last_id);
		
		
		// hook for plugins
		Plugins::intercept('new_entity', array(
			'entity' => $new,
			'module' => $this->module,
		));

		// Notify mailing subscribers about a published material.
		if ($available == 1 && $res['premoder'] === 'confirmed') {
			$notifyCategories = array_merge(array((int)$cats_selector), array_values($extra_cats));
			atm_subscription_notify_material($this->module, $new, $notifyCategories);
		}
		
		//clean cache
		$this->Register['Cache']->clean(CACHE_MATCHING_TAG, array('module_' . $this->module));
		$this->DB->cleanSqlCache();
		if ($this->Log) $this->Log->write('adding ' . $this->module, $this->module . ' id(' . $last_id . ')');
		return $this->showInfoMessage(__('Material successfully added'), '/' . $this->module . '/view/' . $last_id);				  
	}



	/**
	 * 
	 * Create form and fill his data from record which ID
	 * transfered into function. Show errors if an exists
	 * after unsuccessful attempt. Also can get data for filling
	 * from SESSION if user try preview message or create error.
	 *
	 * @param int $id material then to be edit
	 */
	public function edit_form($id = null)
    {
		$id = (int)$id;
		if ( $id < 1 ) redirect('/');
		$writer_status = (!empty($_SESSION['user']['status'])) ? $_SESSION['user']['status'] : 0;

		
		$this->Model->bindModel('attaches');
		$this->Model->bindModel('author');
		$this->Model->bindModel('category');
		$entity = $this->Model->getById($id);
		
		if (!$entity) redirect('/' . $this->module . '/');
		
		
		if (is_object($this->AddFields) && count($entity) > 0) {
			$entity = $this->AddFields->mergeRecords(array($entity), true);
			$entity = $entity[0];
		}
		
		
		//turn access
		if (!$this->ACL->turn(array($this->module, 'edit_materials'), false) 
		&& (!empty($_SESSION['user']['id']) && $entity->getAuthor()->getId() == $_SESSION['user']['id'] 
		&& $this->ACL->turn(array($this->module, 'edit_mine_materials'), false)) === false) {
			return $this->showInfoMessage(__('Permission denied'), '/' . $this->module . '/');
		}

		
		//forming categories list
		$this->_getCatsTree($entity->getCategory()->getId());
		
		// additional categories of the material
		$boundCats = $this->_getBoundCategoryIds($id);
		foreach (array('viewMessage', 'FpsForm') as $sessionKey) {
			if (isset($_SESSION[$sessionKey]) && array_key_exists('extra_cats', $_SESSION[$sessionKey])) {
				$boundCats = (array)$_SESSION[$sessionKey]['extra_cats'];
				break;
			}
		}
		

        $data = array(
			'title' 		=> '', 
			'main_text' 		=> $entity->getMain(), 
			'in_cat' 		=> $entity->getCategory_id(), 
			'description' 	=> '', 
			'tags' 			=> '', 
			'sourse' 		=> '', 
			'sourse_email' 	=> '', 
			'sourse_site' 	=> '', 
			'commented' 	=> '', 
			'available' 	=> '',
		);
		$markers = Validate::getCurrentInputsValues($entity, $data);
		
		
        $markers->setPreview($this->Parser->getPreview($markers->getMain()));
        $markers->setErrors($this->Register['Validate']->getErrors());
        if (isset($_SESSION['viewMessage'])) unset($_SESSION['viewMessage']);
        if (isset($_SESSION['FpsForm'])) unset($_SESSION['FpsForm']);

		
		$sectionsModel = $this->Register['ModManager']->getModelInstance($this->module . 'Categories');
		$cats = $sectionsModel->getCollection();
		$selectedCatId = (int)(($markers->getIn_cat()) ? $markers->getIn_cat() : $markers->getCategory_id());
		
		$selectedCats = array();
		if ($this->useBoundCategories) {
			// all sections of the material: the main one and the additional ones
			$selectedCats = $boundCats;
			if ($selectedCatId > 0) $selectedCats[] = $selectedCatId;
			$selectedCats = array_values(array_unique(array_map('intval', $selectedCats)));
		}
		
		
		//comments and hide
		$commented = ($markers->getCommented()) ? 'checked="checked"' : '';
		if (!$this->ACL->turn(array($this->module, 'record_comments_management'), false)) $commented .= ' disabled="disabled"';
		$available = ($markers->getAvailable()) ? 'checked="checked"' : '';
        if (!$this->ACL->turn(array('loads', 'hide_material'), false)) $available .= ' disabled="disabled"';
		$markers->setAction(get_url('/' . $this->module . '/update/' . $markers->getId()));
		
		
		$markers->setCommented($commented);
		$markers->setAvailable($available);
		
		
		$attaches = $markers->getAttaches();
		$attDelButtons = '';
        if (!empty($attaches)) {
            foreach ($attaches as $key => $attach) {
                $attDelButtons .= '<input type="checkbox" name="' . $attach->getAttach_number()
                . 'dattach"> ' . $attach->getAttach_number() . '. (' . $attach->getFilename() . ')' . "<br />\n";
            }
        }
		
		


		$markers->setMulticats_enabled($this->useBoundCategories);
		if ($this->useBoundCategories) {
			$markers->setSections_selector($this->_buildMultiSelector($cats, $selectedCats));
			$markers->setCats_manage_url($this->ACL->turn(array('panel', 'entry'), false)
				? get_url('/admin/category.php?mod=' . $this->module, false, false) : '');
		} else {
			$markers->setCats_selector($this->_buildSelector($cats, $selectedCatId));
		}
		$markers->setAttaches_delete($attDelButtons);
		$markers->setMax_attaches($this->Register['Config']->read('max_attaches', $this->module));


		//navigation panel
		$navi = array();
		$navi['navigation']  = $this->_buildBreadCrumbs($entity->getCategory_id());
		$this->_globalize($navi);


		setReferer();
		$source = $this->render('editform.html', array('context' => $markers));
		return $this->_view($source);
	}


	/**
	 * 
	 * Validate data and update record into 
	 * Data Base. If an errors, redirect user to add form
	 * and show error message where speaks as not to admit 
	 * errors in the future
	 * 
	 */
	public function update($id = null)
    {
		$id = (int)$id;
		if ($id < 1) redirect('/' . $this->module . '/');
		

		$target = $this->Model->getById($id);
		if (!$target) redirect('/' . $this->module . '/');
		$wasPublished = ((int)$target->getAvailable() === 1 && $target->getPremoder() === 'confirmed');
		
		
		//turn access
		if (!$this->ACL->turn(array($this->module, 'edit_materials'), false) 
		&& (!empty($_SESSION['user']['id']) && $target->getAuthor_id() == $_SESSION['user']['id'] 
		&& $this->ACL->turn(array($this->module, 'edit_mine_materials'), false)) === false) {
			return $this->showInfoMessage(__('Permission denied'), '/' . $this->module . '/');
		}

		// the first selected section becomes the main one
		if ($this->useBoundCategories) $this->_setMainCategoryFromSelection($target->getCategory_id());

        $errors = $this->Register['Validate']->check($this->Register['action']);


		// Check additional fields if an exists.
		// This must be doing after define $error variable.
		if (is_object($this->AddFields)) {
            try {
                $_addFields = $this->AddFields->checkFields();
            } catch (Exception $e) {
                $errors[] = $this->AddFields->getErrors();
            }
		}

		
		
		$fields = array('description', 'tags', 'sourse', 'sourse_email', 'sourse_site');
		$fields_settings = $this->Register['Config']->read('fields', $this->module);
		foreach ($fields as $field) {
			if (empty($_POST[$field]) && in_array($field, $fields_settings)) {
				$$field = '';
			} else {
				$$field = trim($_POST[$field]);
			}
		}
		
		// Обрезаем переменные до длины, указанной в параметре maxlength тега input
		$title  = trim(mb_substr($_POST['title'], 0, 128));
		$edit   = trim($_POST['main_text']);
		$commented = (!empty($_POST['commented'])) ? 1 : 0;
		$available = (!empty($_POST['available'])) ? 1 : 0;
        $in_cat = intval($_POST['cats_selector']);
		
		// categories the material is attached to in addition to the main one
		$extra_cats = array();
		if (!empty($_POST['extra_cats']) && is_array($_POST['extra_cats'])) {
			foreach ($_POST['extra_cats'] as $extraCatId) {
				$extraCatId = intval($extraCatId);
				if ($extraCatId > 0) $extra_cats[$extraCatId] = $extraCatId;
			}
		}
		unset($extra_cats[$in_cat]);

		
		// Если пользователь хочет посмотреть на сообщение перед отправкой
		if (isset($_POST['viewMessage'])) {
			$_SESSION['viewMessage'] = array_merge(array('title' => null, 'main_text' => null, 'in_cat' => $in_cat,
				'description' => null, 'tags' => null, 'sourse' => null, 'sourse_email' => null, 
				'sourse_site' => null, 'commented' => null, 'available' => null), $_POST);
			redirect('/' . $this->module . '/edit_form/' . $id);
		}
		
		
		
		$catModel = $this->Register['ModManager']->getModelInstance($this->module . 'Categories');
		if (!empty($in_cat)) {
			$category = $catModel->getById($in_cat);
			if (!$category) $errors[] = '<li>' . __('Can not find category') . '</li>' . "\n";
		}
		foreach ($extra_cats as $extraCatId) {
			if (!$catModel->getById($extraCatId)) {
				unset($extra_cats[$extraCatId]);
				$errors[] = '<li>' . __('Can not find category') . '</li>' . "\n";
			}
		}
		
	

		// Errors
		if (!empty($errors)) {
			$_SESSION['FpsForm'] = array_merge(array('title' => null, 'main_text' => null, 'in_cat' => $in_cat, 
				'description' => null, 'tags' => null, 'sourse' => null, 'sourse_email' => null, 
				'sourse_site' => null, 'commented' => null, 'available' => null), $_POST);
			$_SESSION['FpsForm']['errors'] = $errors;
			redirect('/' . $this->module . '/edit_form/' . $id);
		}
		
        downloadAttaches($this->module, $id);
		

		if (!$this->ACL->turn(array($this->module, 'record_comments_management'), false)) $commented = '1';
		if (!$this->ACL->turn(array($this->module, 'hide_material'), false)) $available = '1';
		
		
		//remove cache
		$this->Cache->clean(CACHE_MATCHING_TAG, array('module_' . $this->module, 'record_id_' . $id));
		$this->DB->cleanSqlCache();
		
		
		// Auto tags generation
		if (empty($tags)) {
			$TagGen = new MetaTags;
			$tags = $TagGen->getTags($edit);
			$tags = (!empty($tags) && is_array($tags)) ? implode(',', array_keys($tags)) : '';
		}
		

        $max_lenght = $this->Register['Config']->read('max_lenght', $this->module);
		$edit = mb_substr($edit, 0, $max_lenght);
		$data = array(
			'title' 	   => $title,
			'main' 		   => $edit,
			'category_id'  => $in_cat,
			'description'  => $description,
			'tags'         => $tags,
			'sourse'  	   => $sourse,
			'sourse_email' => $sourse_email,
			'sourse_site'  => $sourse_site,
			'commented'    => $commented,
			'available'    => $available,
		);
		$target($data);
		$target->save();
		
		// additional categories of the material
		$this->_saveBoundCategoryIds($id, $extra_cats);
		if (is_object($this->AddFields)) {
			$this->AddFields->save($id, $_addFields);
		}

		// Notify subscribers when a previously hidden/pending material is published.
		if (!$wasPublished && $available == 1 && $target->getPremoder() === 'confirmed') {
			$notifyCategories = array_merge(array((int)$in_cat), array_values($extra_cats));
			atm_subscription_notify_material($this->module, $target, $notifyCategories);
		}


		if ($this->Log) $this->Log->write('editing ' . $this->module, $this->module . ' id(' . $id . ')');
		return $this->showInfoMessage(__('Operation is successful'), getReferer());
	}



	/**
	 * Check user access and if all right
	 * delete record with geting ID.
	 *
	 * @param int $id
	 */
	public function delete($id = null)
    {
		$this->cached = false;
		$id = (int)$id;
		if ($id < 1) redirect('/');


		$target = $this->Model->getById($id);
		if (!$target) redirect('/');
		
		
		//turn access
		if (!$this->ACL->turn(array($this->module, 'delete_materials'), false) 
		&& (!empty($_SESSION['user']['id']) && $target->getAuthor_id() == $_SESSION['user']['id'] 
		&& $this->ACL->turn(array($this->module, 'delete_mine_materials'), false)) === false) {
			return showInfoMessage(__('Permission denied'), '/' . $this->module . '/');
		}
		
		
		//remove cache
		$this->Cache->clean(CACHE_MATCHING_TAG, array('module_' . $this->module, 'record_id_' . $id));
		$this->DB->cleanSqlCache();

		$target->delete();
		
		$user_id = (!empty($_SESSION['user']['id'])) ? intval($_SESSION['user']['id']) : 0;
		if ($this->Log) $this->Log->write('delete ' . $this->module, $this->module . ' id(' . $id . ') user id('.$user_id.')');
		return $this->showInfoMessage(__('Operation is successful'), '/' . $this->module . '/');
	}

	
	
	/**
	* add comment to entity
	*
	* @id (int)    entity ID
	* @return      info message
	*/
	public function add_comment($id = null)
    {
		include_once(ROOT . '/sys/inc/includes/add_comment.php');
	}
	
	
	/**
	* add comment form to entity
	*
	* @id (int)    entity ID
	* @return      html form
	*/
	private function _add_comment_form($id = null)
    {
		include_once(ROOT . '/sys/inc/includes/_add_comment_form.php');
		return $html;
	}
	
	
	
	/**
	* edit comment form to entity
	*
	* @id (int)    comment ID
	* @return      html form
	*/
	public function edit_comment_form($id = null)
    {
		include_once(ROOT . '/sys/inc/includes/edit_comment_form.php');
	}
	
	
	
	/**
	* update comment
	*
	* @id (int)    comment ID
	* @return      info message
	*/
	public function update_comment($id = null)
    {
		include_once(ROOT . '/sys/inc/includes/update_comment.php');
	}
	
	
	
	/**
	* get comments for entity
	*
	* @id (int)    entity ID
	* @return      html comments list
	*/
	private function _get_comments($entity = null)
    {
		include_once(ROOT . '/sys/inc/includes/_get_comments.php');
		return $html;
	}
	
	
	
	/**
	* delete comment
	*
	* @id (int)    comment ID
	* @return      info message
	*/
	public function delete_comment($id = null)
    {
		include_once(ROOT . '/sys/inc/includes/delete_comment.php');
	}



	public function set_rating($id = null)
    {
		include_once(ROOT . '/sys/inc/includes/set_rating.php');
	}		
	
	

	/**
	* @param int $id - record ID
	*
	* update date by record also up record in recods list
	*/
	public function upper($id)
    {
		//turn access
		$this->ACL->turn(array($this->module, 'up_materials'));
		$id = (int)$id;
		if ($id < 1) redirect('/' . $this->module . '/');

		
		$entity = $this->Model->getById($id);
		if (!$entity) redirect('/' . $this->module . '/');
		
		$entity->setDate(date("Y-m-d H-i-s"));
		$entity->save();
		return $this->showInfoMessage(__('Operation is successful'), '/' . $this->module . '/');
	}

	
	
	/**
	* @param int $id - record ID
	*
	* allow record be on home page
	*/
	public function on_home($id)
    {
		//turn access
		$this->ACL->turn(array($this->module, 'on_home'));
		$id = (int)$id;
		if ($id < 1) redirect('/' . $this->module . '/');

		
		$entity = $this->Model->getById($id);
		if (!$entity) redirect('/' . $this->module . '/');
		
		$entity->setView_on_home('1');
		$entity->save();
		return $this->showInfoMessage(__('Operation is successful'), '/' . $this->module . '/');
	}


	
	/**
	* @param int $id - record ID
	*
	* denied record be on home page
	*/
	public function off_home($id)
    {
		//turn access
		$this->ACL->turn(array($this->module, 'on_home'));
		$id = (int)$id;
		if ($id < 1) redirect('/' . $this->module . '/');

		
		$entity = $this->Model->getById($id);
		if (!$entity) redirect('/' . $this->module . '/');
		
		$entity->setView_on_home('0');
		$entity->save();
		return $this->showInfoMessage(__('Operation is successful'), '/' . $this->module . '/');
	}
	
	
	
	/**
	* @param int $id - record ID
	*
	* fix or unfix record on top on home page
	*/
	public function fix_on_top($id)
    {
		$this->ACL->turn(array($this->module, 'on_home'));
		$id = (int)$id;
		if ($id < 1) redirect('/' . $this->module . '/');

		$target = $this->Model->getById($id);
		if (!$target) redirect('/');
		
		$curr_state = $target->getOn_home_top();
		$dest = ($curr_state) ? '0' : '1';
		$target->setOn_home_top($dest);
		$target->save();
		return $this->showInfoMessage(__('Operation is successful'), '/' . $this->module . '/');
	}
	
	
	
	
	/**
	* @param int $id - record ID
	*
	* fix or unfix record on top on home page
	*/
	public function premoder($id, $type)
    {
		$this->ACL->turn(array('other', 'can_premoder'));
		$id = (int)$id;
		if ($id < 1) redirect('/' . $this->module . '/');
		
		if (!in_array((string)$type, $this->premoder_types)) 
			return $this->showInfoMessage(__('Some error occurred'), '/' . $this->module . '/');

		$target = $this->Model->getById($id);
		if (!$target) redirect('/');
		$wasPublished = ((int)$target->getAvailable() === 1 && $target->getPremoder() === 'confirmed');
		
		$target->setPremoder((string)$type);
		$target->save();

		if ($type === 'confirmed' && !$wasPublished && (int)$target->getAvailable() === 1) {
			atm_subscription_notify_material(
				$this->module,
				$target,
				atm_subscription_get_entity_category_ids($this->module, $target)
			);
		}
		return $this->showInfoMessage(__('Operation is successful'), '/' . $this->module . '/');
	}
	
	
	
	
	/**
	* @param array $record - assoc record array
	* @return string - admin buttons
	*
	* create and return admin bar
	*/
	protected function _getAdminBar($record)
    {
		$moder_panel = '';
        $uid = $record->getAuthor_id();
        $id = $record->getId();
		
		
		if ($this->ACL->turn(array('other', 'can_premoder'), false) && 'nochecked' == $record->getPremoder()) {
			$moder_panel .= get_link('', '/' . $this->module . '/premoder/' . $id . '/confirmed',
				array(
					'class' => 'fps-premoder-confirm', 
					'title' => 'Confirm', 
					'onClick' => "return confirm('" . __('Are you sure') . "')",
				)) . '&nbsp;';
			$moder_panel .= get_link('', '/' . $this->module . '/premoder/' . $id . '/rejected',
				array(
					'class' => 'fps-premoder-reject', 
					'title' => 'Reject', 
					'onClick' => "return confirm('" . __('Are you sure') . "')",
				)) . '&nbsp;';
		
		
		} else if ($this->ACL->turn(array('other', 'can_premoder'), false) && 'rejected' == $record->getPremoder()) {
			$moder_panel .= get_link('', '/' . $this->module . '/premoder/' . $id . '/confirmed',
				array(
					'class' => 'fps-premoder-confirm', 
					'title' => 'Confirm', 
					'onClick' => "return confirm('" . __('Are you sure') . "')",
				)) . '&nbsp;';
		}
		

		if ($this->ACL->turn(array($this->module, 'edit_materials'), false) 
		|| (!empty($_SESSION['user']['id']) && $uid == $_SESSION['user']['id']
		&& $this->ACL->turn(array($this->module, 'edit_mine_materials'), false))) {
			$moder_panel .= get_link('', '/' . $this->module . '/edit_form/' . $id, 
				array(
					'class' => 'fps-edit',
					'title' => 'Edit',
				)) . '&nbsp;';
		}
		
		if ($this->ACL->turn(array($this->module, 'up_materials'), false)) {
			$moder_panel .= get_link('', '/' . $this->module . '/fix_on_top/' . $id,
				array(
					'class' => 'fps-star', 
					'onClick' => "return confirm('" . __('Are you sure') . "')",
					'title' => 'Fix on top',
				)) . '&nbsp;';
			$moder_panel .= get_link('', '/' . $this->module . '/upper/' . $id,
				array(
				'class' => 'fps-up', 
				'onClick' => "return confirm('" . __('Are you sure') . "')",
				'title' => 'Upper',
			)) . '&nbsp;';
		}
		
		if ($this->ACL->turn(array($this->module, 'on_home'), false)) {
				if ($record->getView_on_home() == 1) {
					$moder_panel .= get_link('', '/' . $this->module . '/off_home/' . $id, array(
						'class' => 'fps-on', 
						'onClick' => "return confirm('" . __('Are you sure') . "')",
						'title' => 'On home',
					)) . '&nbsp;';
				} else {
					$moder_panel .= get_link('', '/' . $this->module . '/on_home/' . $id, array(
						'class' => 'fps-off',
						'onClick' => "return confirm('" . __('Are you sure') . "')",
						'title' => 'Off home',
					)) . '&nbsp;';
				}
		}
		
		if ($this->ACL->turn(array($this->module, 'delete_materials'), false) 
		|| (!empty($_SESSION['user']['id']) && $uid == $_SESSION['user']['id']
		&& $this->ACL->turn(array($this->module, 'delete_mine_materials'), false))) {
			$moder_panel .= get_link('', '/' . $this->module . '/delete/' . $id,
				array(
					'class' => 'fps-delete', 
					'onClick' => "return confirm('" . __('Are you sure') . "')",
					'title' => 'Delete',
				)) . '&nbsp;';
		}
		
		
		return $moder_panel;
	}




    /**
     * RSS for news
	 *
     */
    public function rss() {
		include_once ROOT . '/sys/inc/includes/rss.php';
    }
	
	
	
	protected function _getValidateRules()
	{
		$max_attach = Config::read('max_attaches', $this->module);
		if (empty($max_attach) || !is_numeric($max_attach)) $max_attach = 5;
		$rules = array(
			'add' => array(
				'title' => array(
					'required' => true,
					'max_lenght' => 250,
					'title' => 'Title',
				),
				'main_text' => array(
					'required' => true,
					'max_lenght' => Config::read('max_lenght', $this->module),
					'title' => 'Text',
				),
				'cats_selector' => array(
					'required' => true,
					'pattern' => V_INT,
					'max_lenght' => 11,
					'title' => __('Sections'),
				),
				'description' => array(
					'required' => 'editable',
				),
				'tags' => array(
					'required' => 'editable',
					'pattern' => V_TITLE,
				),
				'sourse' => array(
					'required' => 'editable',
					'pattern' => V_TITLE,
				),
				'sourse_email' => array(
					'required' => 'editable',
					'pattern' => V_MAIL,
				),
				'sourse_site' => array(
					'required' => 'editable',
					'pattern' => V_URL,
				),
				'files__attach' => array(
					'for' => array(
						'from' => 1,
						'to' => $max_attach,
					),
					'type' => 'image',
					'max_size' => Config::read('max_attaches_size', $this->module),
				),
				'commented' => array(),
				'available' => array(),
			),
			'update' => array(
				'title' => array(
					'required' => true,
					'max_lenght' => 250,
					'title' => 'Title',
				),
				'main_text' => array(
					'required' => true,
					'max_lenght' => Config::read('max_lenght', $this->module),
					'title' => 'Text',
				),
				'cats_selector' => array(
					'required' => true,
					'pattern' => V_INT,
					'max_lenght' => 11,
					'title' => __('Sections'),
				),
				'description' => array(
					'required' => 'editable',
				),
				'tags' => array(
					'required' => 'editable',
					'pattern' => V_TITLE,
				),
				'sourse' => array(
					'required' => 'editable',
					'pattern' => V_TITLE,
				),
				'sourse_email' => array(
					'required' => 'editable',
					'pattern' => V_MAIL,
				),
				'sourse_site' => array(
					'required' => 'editable',
					'pattern' => V_URL,
				),
				'files__attach' => array(
					'for' => array(
						'from' => 1,
						'to' => $max_attach,
					),
					'type' => 'image',
					'max_size' => Config::read('max_attaches_size', $this->module),
				),
				'commented' => array(),
				'available' => array(),
			),
			'add_comment' => array(
				'login' => array(
					'required' => true,
					'pattern' => V_TITLE,
					'max_lenght' => 40,
				),
				'message' => array(
					'required' => true,
				),
				'captcha_keystring' => array(
					'pattern' => V_CAPTCHA,
					'title' => 'Kaptcha',
				),
			),
			'update_comment' => array(
				'login' => array(
					'required' => true,
					'pattern' => V_TITLE,
					'max_lenght' => 40,
				),
				'message' => array(
					'required' => true,
				),
				'captcha_keystring' => array(
					'pattern' => V_CAPTCHA,
					'title' => 'Kaptcha',
				),
			),
			'upload_attaches' => array(
				'files__attach' => array(
					'for' => array(
						'from' => 1,
						'to' => $max_attach,
					),
					'type' => 'image',
					'max_size' => Config::read('max_attaches_size', $this->module),
				),
			),
		);
		
		return $rules;
	}	
}

