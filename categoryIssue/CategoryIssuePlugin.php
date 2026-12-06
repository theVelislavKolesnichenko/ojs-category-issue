<?php

/**
 * Category issue links for OJS 3.4 and 3.5.
 * SPDX-License-Identifier: GPL-3.0-only
 */

namespace APP\plugins\generic\categoryIssue;

use APP\core\Application;
use APP\facades\Repo;
use APP\template\TemplateManager;
use PKP\core\PKPApplication;
use PKP\plugins\GenericPlugin;
use PKP\plugins\Hook;

class CategoryIssuePlugin extends GenericPlugin
{
    private bool $isCategoryPage = false;
    private array $issues = [];
    private array $rendered = [];

    public function register($category, $path, $mainContextId = null)
    {
        $success = parent::register($category, $path, $mainContextId);
        if ($success && $this->getEnabled($mainContextId)) {
            Hook::add('TemplateManager::display', [$this, 'prepareCategory']);
            Hook::add('Templates::Issue::Issue::Article', [$this, 'displayIssue']);
        }
        return $success;
    }

    public function getDisplayName()
    {
        return __('plugins.generic.categoryIssue.displayName');
    }

    public function getDescription()
    {
        return __('plugins.generic.categoryIssue.description');
    }

    /** Load assets on category pages and reset the issue lookup cache. */
    public function prepareCategory($hookName, $args): bool
    {
        $this->isCategoryPage = $args[1] === 'frontend/pages/catalogCategory.tpl';
        $this->issues = [];
        $this->rendered = [];
        if (!$this->isCategoryPage) {
            return Hook::CONTINUE;
        }

        $templateMgr = $args[0];
        $request = Application::get()->getRequest();
        $base = $request->getBaseUrl() . '/' . $this->getPluginPath();
        $templateMgr->addStyleSheet('categoryIssue', $base . '/css/categoryIssue.css?v=1.0.2', [
            'contexts' => ['frontend'],
            'priority' => TemplateManager::STYLE_SEQUENCE_LAST,
        ]);
        $templateMgr->addJavaScript('categoryIssue', $base . '/js/categoryIssue.js?v=1.0.2', [
            'contexts' => ['frontend'],
            'priority' => TemplateManager::STYLE_SEQUENCE_LAST,
        ]);
        return Hook::CONTINUE;
    }

    /** Add the issue link to an article summary. */
    public function displayIssue($hookName, $args): bool
    {
        if (!$this->isCategoryPage) {
            return Hook::CONTINUE;
        }
        $submission = $args[1]->getTemplateVars('article');
        if (!$submission || isset($this->rendered[$submission->getId()])) {
            return Hook::CONTINUE;
        }

        $publication = $submission->getCurrentPublication();
        $issueId = (int) ($publication ? $publication->getData('issueId') : 0);
        $contextId = (int) $submission->getData('contextId');
        $request = Application::get()->getRequest();
        $context = $request->getContext();
        if (!$issueId || !$context || $contextId !== (int) $context->getId()) {
            return Hook::CONTINUE;
        }

        $key = $contextId . ':' . $issueId;
        if (!array_key_exists($key, $this->issues)) {
            $this->issues[$key] = Repo::issue()->get($issueId, $contextId);
        }
        $issue = $this->issues[$key];
        if (!$issue || !$issue->getPublished() || (int) $issue->getJournalId() !== $contextId) {
            return Hook::CONTINUE;
        }

        $hasNumber = trim((string) $issue->getNumber()) !== '';
        $hasYear = (bool) $issue->getYear();
        if (!$hasNumber && !$hasYear) {
            return Hook::CONTINUE;
        }
        $identification = $issue->getIssueIdentification([
            'showVolume' => false,
            'showNumber' => $hasNumber,
            'showYear' => $hasYear,
            'showTitle' => false,
        ]);
        $url = $request->getDispatcher()->url(
            $request,
            PKPApplication::ROUTE_PAGE,
            $context->getPath(),
            'issue',
            'view',
            [$issue->getBestIssueId()]
        );

        $escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $args[2] .= '<div class="category-issue" data-category-issue-for="' . (int) $submission->getId() . '">'
            . '<span class="category-issue__label">' . $escape(__('plugins.generic.categoryIssue.publishedIn')) . '</span> '
            . '<a class="category-issue__link" href="' . $escape($url) . '">' . $escape($identification) . '</a>'
            . '</div>';
        $this->rendered[$submission->getId()] = true;
        return Hook::CONTINUE;
    }
}
