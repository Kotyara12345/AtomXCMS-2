<?php 
$wysibbEditorBody = '<script>
$(document).ready(function() {
	var wbbOpt = {
		smileList: [
		{% for smile in smiles_list %}
			{title:"{{ smile.from }}", img: \'<img src="{{ www_root }}/sys/img/smiles/{{ smiles_set }}/{{ smile.to }}" class="sm">\', bbcode:"{{ smile.from }}"},
		{% endfor %}
		]
	}
	$("#editor").wysibb(wbbOpt)
});
</script>';
$wysibbEditorHead = '<script src="{{ www_root }}/sys/plugins/wysibb/public/jquery.wysibb.min.js"></script>
<script src="{{ www_root }}/sys/plugins/wysibb/public/fapos2.js?v={{ version }}"></script>
<link rel="stylesheet" href="{{ www_root }}/sys/plugins/wysibb/public/%s" />
<link rel="stylesheet" href="{{ www_root }}/sys/js/emoji/emoji-picker.css" />
<script src="{{ www_root }}/sys/js/emoji/emoji-picker.js"></script>';
$wysibbEditorQuote = 'onClick="quoteSelection(\'{{ post.author.name }}\');" onMouseOver="catchSelection(); this.className=\'quoteAuthorOver\'" onMouseOut="this.className=\'quoteAuthor\'"';
$wysibbEditorName = 'onClick="$(\'#editor\').insertAtCursor(\'<b>{{ post.author.name }}</b>, \', false); return false;"';
$editor_set = array (
  0 =>
  array (
    'title' => 'WysiBB (светлая схема)',
    'editor_head' => sprintf($wysibbEditorHead, 'wbbtheme.css'),
    'editor_body' => $wysibbEditorBody,
    'editor_buttons' => '',
    'editor_text' => '',
    'editor_forum_text' => '',
    'editor_forum_quote' => $wysibbEditorQuote,
    'editor_forum_name' => $wysibbEditorName,
    'default' => true,
  ),
  1 => 
  array (
    'title' => 'WysiBB (темная схема)',
    'editor_head' => sprintf($wysibbEditorHead, 'wbbtheme_dark.css'),
    'editor_body' => $wysibbEditorBody,
    'editor_buttons' => '',
    'editor_text' => 'style="background:#333;color:#fff;"',
    'editor_forum_text' => 'style="background:#333;color:#fff;"',
    'editor_forum_quote' => $wysibbEditorQuote,
    'editor_forum_name' => $wysibbEditorName,
    'default' => false,
  ),
);
?>
