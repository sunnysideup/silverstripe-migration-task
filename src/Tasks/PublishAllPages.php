<?php

namespace Sunnysideup\MigrateData\Tasks;

use Symfony\Component\Console\Input\InputInterface;
use SilverStripe\PolyExecution\PolyOutput;
use Symfony\Component\Console\Command\Command;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Core\Config\Config;
use SilverStripe\Core\Environment;
use SilverStripe\Dev\BuildTask;
use SilverStripe\ORM\DataObject;
use SilverStripe\Versioned\Versioned;
use Sunnysideup\Flush\FlushNowImplementor;

/**
 * This code is stolen from somewhere, but unfortunately I am not sure exactly where.
 * my guess is that it used to be in the CMS.
 */
class PublishAllPages extends BuildTask
{
    protected string $title = 'Publish All Pages';

    protected static string $description = 'Publish All Pages on the Entire Site (copy content from draft to live)';

    protected $step = 10;

    protected $allowed = true;

    protected $onlyPublishedPages = false;

    public function setAllowed(?bool $allowed = true): self
    {
        $this->allowed = $allowed;

        return $this;
    }

    public function setOnlyPublishedPages(?bool $bool = true): self
    {
        $this->onlyPublishedPages = $bool;

        return $this;
    }

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        if (! $this->allowed) {
            FlushNowImplementor::do_flush('Not allowed to run this task.');

            return Command::FAILURE;
        }

        Environment::increaseTimeLimitTo();
        Environment::increaseMemoryLimitTo();
        Config::modify()->set(DataObject::class, 'validation_enabled', false);
        $start = 0;
        $pages = SiteTree::get()->limit($this->step, $start);
        FlushNowImplementor::do_flush('<ol>');
        $count = 0;
        while ($pages->exists()) {
            foreach ($pages as $page) {
                if ($this->onlyPublishedPages && ! $page->isPublished()) {
                    continue;
                }

                $isPublished = $page->isPublished() && ! $page->isModifiedOnDraft();
                FlushNowImplementor::do_flush('publishing: ' . $page->Title, 'created');
                $page->writeToStage(Versioned::DRAFT, true);
                if ($isPublished) {
                    $page->copyVersionToStage(Versioned::DRAFT, Versioned::LIVE);
                    $page->publishRecursive();
                }

                $page->destroy();
                unset($page);
                ++$count;
            }

            $start += $this->step;
            $pages = SiteTree::get()->limit($this->step, $start);
        }

        FlushNowImplementor::do_flush('</ol>');
        FlushNowImplementor::do_flush('<h2>--- PUBLISHED ' . $count . ' Pages ---</h2>');

        return Command::SUCCESS;
    }
}
