<?php
/*---------------------------------------------\
|											   |
| @Author:       Andrey Brykin (Drunya)        |
| @Version:      1.6.0                         |
| @Project:      CMS                           |
| @Package       AtomX CMS                     |
| @subpackege    Chat Module                   |
| @copyright     ©Andrey Brykin 2010-2013      |
| @last mod      2013/11/01                    |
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



#[\AllowDynamicProperties]
class ChatModule extends Module {
	/**
	* @template  layout for module
	*/
	public $template = 'chat';
	/**
	* @module_title  title of module
	*/
	public $module_title = 'Чат';
	/**
	* @module module indentifier
	*/
	public $module = 'chat';

	

	
	/**
	* default action ( show add form and iframe for messages )
	*
	* @return view content
	*/
	public function index() {
		$content = '';
		if ($this->ACL->turn(array('chat', 'add_materials'), false)) {
			$content = $this->add_form();
		} else {
			$content = __('Permission denied');
		}
		return $this->_view($content);
	}
	
	
	
	/**
	*  show messages list 
	*
	* @return view content
	*/
	public function view_messages() {
		$content = '';
		//$this->template = '';
		$chatDataPath = ROOT . '/sys/tmp/chat/messages.dat';
		
		
		$data = $this->readMessages($chatDataPath);
		if (!empty($data)) {
				$data = array_reverse($data);
				
				
				foreach ($data as $key => &$record) {
					if (!is_array($record)) {
						unset($data[$key]);
						continue;
					}
				
					// Escape the message once, then parse BB codes, links and smiles into safe HTML
					$message = isset($record['message']) ? (string) $record['message'] : '';
					$record['message'] = $this->Register['PrintText']->parseBBCodes($message, $record, 'chat');
				
					/* view ip adres if admin */
					if ($this->ACL->turn(array('chat', 'delete_materials'), false)) {
						$ip = isset($record['ip']) ? (string) $record['ip'] : '';
						$record['ip'] = '<noindex><a rel="nofollow" target="_blank" href="https://apps.db.ripe.net/search/query.html?searchtext='
							. h($ip) . '" class="fps-ip" title="IP: ' . h($ip) . '"></a></noindex>';
					} else {
						$record['ip'] = '';
					}
				}
				unset($record);
				
				$content = $this->render('list.html', array('messages' => $data));
		}

        $this->showAjaxResponse(array('result' => $content));
	}
	

	
	/**
	* add message form
	*
	* @return  none
	*/
	public function add() {
		$ACL = $this->Register['ACL'];
	
		if (!$ACL->turn(array('chat', 'add_materials'), false)) {
			return;
		}

		
		/* cut and trim values */
		$name    = (!empty($_SESSION['user'])) ? h($_SESSION['user']['name']) : __('Guest');
		$message = trim($_POST['message']);
		$name    = trim($name);
		$message = trim($message);
		$ip      = (!empty($_SERVER['REMOTE_ADDR'])) ? $_SERVER['REMOTE_ADDR'] : '';
		$keystring = (isset($_POST['keystring'])) ? trim($_POST['keystring']) : '';


		$errors = array();
		$valobj = $this->Register['Validate'];

		if (!empty($name) && !$valobj->cha_val($name, V_TITLE))  
			$errors[] = __('Wrong chars in field "login"');
			
			
		// Check captcha if need exists	 
		if (!$ACL->turn(array('other', 'no_captcha'), false)) {
			// Проверяем поле "код"
			if (!empty($keystring)) {				
				if (!$this->Register['Protector']->checkCaptcha('chatsend', $keystring))
					$errors[] = __('Wrong protection code');
			}
			$this->Register['Protector']->cleanCaptcha('chatsend');
		} else {
			$this->Register['Validate']->disableFieldCheck('keystring');
		}


        // Check fields
        $errors_ = $this->Register['Validate']->check($this->Register['action']);
        $errors = array_merge($errors, $errors_);

		
		/* remember name */
		$_SESSION['chat_name'] = $name;
		
		/* if an errors */
		if (!empty($errors)) {
			$_SESSION['addForm'] = array();
			$_SESSION['addForm']['errors'] = $this->Register['DocParser']->wrapErrors($errors);;
			$_SESSION['addForm']['name'] = $name;
			$_SESSION['addForm']['message'] = $message;
			die($_SESSION['addForm']['errors']);
		}
		
		/* create dir for chat tmp file if not exists */
		if (!file_exists(ROOT . '/sys/tmp/chat/')) mkdir(ROOT . '/sys/tmp/chat/', 0777, true);
		$messageData = array(
			'name' => $name,
			'message' => $message,
			'ip' => $ip,
			'date' => date("Y-m-d H:i"),
		);
		
		if (!$this->appendMessage(ROOT . '/sys/tmp/chat/messages.dat', $messageData)) {
			die('error');
		}
		die('ok');
		
	}
	
	
	
	/**
	* view add message form
	*
	* @return (str)  add form
	*/
	public static function add_form() {
        $Register = Register::getInstance();
		$Parser = $Register['DocParser'];
		$Parser->templateDir = 'chat';
		$ACL = $Register['ACL'];
		if (!$ACL->turn(array('chat', 'add_materials'), false)) 
			return __('Dont have permission to write post');
	

		$markers = array();

		/* if an errors */
		if (isset($_SESSION['addForm'])) {
			$message  = $_SESSION['addForm']['message'];
			$name     = $_SESSION['addForm']['name'];
			unset( $_SESSION['addForm'] );
		} else if (isset($_SESSION['chat_name'])) {
			$message = '';
			$name    = (!empty($_SESSION['chat_name'])) ? $_SESSION['chat_name'] : '';
		} else {
			$message = '';
			$name = (!empty($_SESSION['user']['name'])) ? $_SESSION['user']['name'] : '';
		}
		

		if (!$ACL->turn(array('other', 'no_captcha'), false)) {
			$Register = Register::getInstance();
			list ($captcha, $captcha_text) = $Register['Protector']->getCaptcha('chatsend');
			$markers['captcha'] = $captcha;
			$markers['captcha_text'] = $captcha_text;
		}
		$markers['action'] = get_url('/chat/add/');
		$markers['login'] = h($name);
		$markers['message'] = h($message);

		
		
		$View = $Register['Viewer'];
		$View->setLayout('chat');
		$source = $View->view('addform.html', array('data' => $markers));


		return $source;
	}

	/**
	 * Load chat messages from the temporary store.
	 * A truncated or invalid file must not break chat rendering or posting.
	 */
	private function readMessages($path) {
		if (!is_readable($path)) {
			return array();
		}

		$data = @unserialize(file_get_contents($path), array('allowed_classes' => false));
		return is_array($data) ? $data : array();
	}

	/**
	 * Append one message while holding an exclusive lock for the entire
	 * read-modify-write operation. This prevents concurrent requests from
	 * overwriting each other's messages.
	 */
	private function appendMessage($path, $message) {
		$file = @fopen($path, 'c+');
		if (!$file || !flock($file, LOCK_EX)) {
			if ($file) {
				fclose($file);
			}
			return false;
		}

		try {
			rewind($file);
			$raw = stream_get_contents($file);
			$data = is_string($raw) ? @unserialize($raw, array('allowed_classes' => false)) : false;
			if (!is_array($data)) {
				$data = array();
			}
			while (count($data) >= 50) {
				array_shift($data);
			}
			$data[] = $message;

			$serialized = serialize($data);
			if (!ftruncate($file, 0)) {
				return false;
			}
			rewind($file);
			return fwrite($file, $serialized) === strlen($serialized) && fflush($file);
		} finally {
			flock($file, LOCK_UN);
			fclose($file);
		}
	}
	
	
	
	protected function _getValidateRules()
	{
		$rules = array(
			'add' => array(
				'message' => array(
					'required' => true,
					'max_lenght' => Config::read('max_lenght', 'chat'),
				),
				'keystring' => array(
					'required' => true,
					'pattern' => V_CAPTCHA,
                    'title' => 'Keystring (captcha)',
				),
			),
		);
		return $rules;
	}
}

