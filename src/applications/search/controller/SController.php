<?php
class SController extends PwBaseController {
	
	public function run() {
		$keyword = $this->getInput('keyword');
		$type = $this->getInput('type', 'get', 'thread');
		$url = WindUrlHelper::createUrl('extensions/search/index/run', array(
			'keywords' => $keyword,
			'type' => $type
		));
		$this->forwardRedirect($url);
	}
}