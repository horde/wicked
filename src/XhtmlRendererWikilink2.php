<?php

namespace Horde\Wicked;

use Horde\Text\Wiki\WikiRendererBase;
use Horde\Text\Wiki\XhtmlRendererWikilink;
use Wicked_Driver;
use Horde_Registry;
use Wicked;
use Horde\Wicked\WickedConfig;

/**
 * @package Wicked
 */
class XhtmlRendererWikilink2 extends XhtmlRendererWikilink
{
    public function __construct(WickedEngine $engine, public readonly Wicked_Driver $storageDriver, Horde_Registry $registry)
    {
        parent::__construct($engine);
        // Configure the PageExists callback
        $this->conf['exists_callback'] = function ($page) {
            return $this->storageDriver->pageExists($page);
        };
    }
    /**
     * Renders a token into XHTML.
     *
     * @access public
     *
     * @param array $options The "options" portion of the token (second
     * element).
     *
     * @return string The text rendered from the token options.
     */
    public function token($options)
    {
        // make nice variable names (page, anchor, text, type)
        extract($options);

        // is there a "page existence" callback?
        // we need to access it directly instead of through
        // getConf() because we'll need a reference (for
        // object instance method callbacks).
        if (isset($this->conf['exists_callback'])) {
            $callback = & $this->conf['exists_callback'];
        } else {
            $callback = false;
        }

        if ($callback) {
            // use the callback function
            $exists = call_user_func($callback, $page);
        } else {
            $config = $injector->get('WickedConfig');
            // no callback, go to the naive page array.
            $list = $this->getConf('pages');
            if (is_array($list)) {
                // yes, check against the page list
                $exists = in_array($page, $list);
            } else {
                // no, assume it exists
                $exists = true;
            }
        }

        $anchor = $this->urlEncode(substr($anchor, 1));
        if (strlen($anchor)) {
            $anchor = '#' . $anchor;
        }

        // Does the page exist?
        if ($exists) {
            //            $href = sprintf(preg_replace('/%(?!s)/', '%%', $this->getConf('view_url')), $config->get('urls.pretty') == 'rewrite' ? htmlspecialchars($page) : $this->urlEncode($page)) . $anchor;
            $href = Wicked::url($page);

            // get the CSS class and generate output
            $css = ' class="' . $this->textEncode($this->getConf('css')) . '"';

            $start = '<a' . $css . ' href="' . $this->textEncode($href) . '">';
            $end = '</a>';
        } else {
            $config = $injector->get('WickedConfig');
            $new_url = $this->getConf('new_url');
            if (!$new_url) {
                return $this->textEncode($text);
            }

            //            $href = sprintf(preg_replace('/%(?!s)/', '%%', $new_url), $config->get('urls.pretty') == 'rewrite' ? htmlspecialchars($page) : $this->urlEncode($page));
            $href = Wicked::url($page);

            // get the appropriate CSS class and new-link text
            $css = ' class="' . $this->textEncode($this->getConf('css_new')) . '"';
            $new = $this->getConf('new_text');

            // what kind of linking are we doing?
            $pos = $this->getConf('new_text_pos');
            if (! $pos || ! $new) {
                // no position (or no new_text), use css only on the page name

                $start = '<a' . $css . ' href="' . $this->textEncode($href) . '">';
                $end = '</a>';
            } elseif ($pos == 'before') {
                // use the new_text BEFORE the page name
                $start = '<a' . $css . ' href="' . $this->textEncode($href) . '">' . $this->textEncode($new) . '</a>';
                $end = '';
            } else {
                // default, use the new_text link AFTER the page name
                $start = '';
                $end = '<a' . $css . ' href="' . $this->textEncode($href) . '">' . $this->textEncode($new) . '</a>';
            }
        }
        if (!strlen($text)) {
            $start .= $this->textEncode($page);
        }
        if (isset($type)) {
            switch ($type) {
                case 'start':
                    $output = $start;
                    break;
                case 'end':
                    $output = $end;
                    break;
            }
        } else {
            $output = $start . $this->textEncode($text) . $end;
        }
        return $output;
    }
}
