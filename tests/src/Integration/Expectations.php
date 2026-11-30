<?php

declare(strict_types=1);

/*
 * This file is part of the "phpstan-typo3-dead-code" Composer package.
 *
 * (c) Konrad Michalik <hej@konradmichalik.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KonradMichalik\PhpStanTypo3DeadCode\Tests\Integration;

/**
 * Sorted detector messages for tests/Fixtures/Project, shared by the in-process and the command line tests.
 */
final class Expectations
{
    // The detector honours @api only inside analysedPaths, which the in-process test container leaves empty.
    public const PUBLIC_API_IN_PROCESS = 'Unused Fixture\Project\ContextUtility::publicApi';

    public const DEAD = [
        'Property Fixture\Project\ExampleEvent::$items is never read',
        'Property Fixture\Project\ExampleEvent::$items is never written',
        'Property Fixture\Project\ExampleEvent::$payload is never read',
        'Property Fixture\Project\FluidRecord::$identifier is never read',
        'Property Fixture\Project\FluidRecord::$tags is never read',
        'Property Fixture\Project\FluidRecord::$word is never read',
        'Property Fixture\Project\Post::$instances is never read',
        'Unused Fixture\Other\ExampleController::list',
        'Unused Fixture\Project\AttributedService::notAnEntryPoint',
        'Unused Fixture\Project\BlogController::renderTeaser',
        'Unused Fixture\Project\ClassLevelListener::notHandling',
        'Unused Fixture\Project\ConcreteNamedEvent::getName',
        'Unused Fixture\Project\ContextUtility::commentedOut',
        'Unused Fixture\Project\ContextUtility::deadUtility',
        'Unused Fixture\Project\CustomWebhookMessage::createFromEvent',
        'Unused Fixture\Project\DataHandlerHook::notAHook',
        'Unused Fixture\Project\DefaultWebhookMessage::notTheFactory',
        'Unused Fixture\Project\ExampleController::initializeView',
        'Unused Fixture\Project\ExampleController::neverCalled',
        'Unused Fixture\Project\ExampleController::notExtbaseAction',
        'Unused Fixture\Project\ExampleController::renderStatic',
        'Unused Fixture\Project\ExampleEvent::getValue',
        'Unused Fixture\Project\ExampleRepository::injectHidden',
        'Unused Fixture\Project\FluidRecord::getAuthor',
        'Unused Fixture\Project\FluidRecord::getHeader',
        'Unused Fixture\Project\FluidRecord::getSecret',
        'Unused Fixture\Project\FluidRecord::getSubtitle',
        'Unused Fixture\Project\FluidRecord::getSummary',
        'Unused Fixture\Project\FluidRecord::getTitle',
        'Unused Fixture\Project\FluidRecord::hasTags',
        'Unused Fixture\Project\FluidRecord::isPublished',
        'Unused Fixture\Project\FluidRecord::isVisible',
        'Unused Fixture\Project\FormEvaluation::notAHook',
        'Unused Fixture\Project\HelperArgument::setName',
        'Unused Fixture\Project\HookRegistrar::register',
        'Unused Fixture\Project\NamedEvent::getName',
        'Unused Fixture\Project\NestedHook::notAHook',
        'Unused Fixture\Project\NotAModel::getTitle',
        'Unused Fixture\Project\NotAModel::setTitle',
        'Unused Fixture\Project\Notification::getTemplate',
        'Unused Fixture\Project\Notification::notASetter',
        'Unused Fixture\Project\NotificationController::helper',
        'Unused Fixture\Project\NullsafeEvent::getValue',
        'Unused Fixture\Project\Post::getDefaults',
        'Unused Fixture\Project\Post::reset',
        'Unused Fixture\Project\Post::settle',
        'Unused Fixture\Project\RegisteredCallback::notRun',
        'Unused Fixture\Project\RegisteredHook::notAHook',
        'Unused Fixture\Project\ScannedUtility::commentedOutXml',
        'Unused Fixture\Project\SelfRegistering::register',
        'Unused Fixture\Project\ServiceListener::notListening',
        'Unused Fixture\Project\UndispatchedEvent::getValue',
        'Unused Fixture\Project\VariableHook::notAHook',
    ];

    public const EVENT_API = [
        'Property Fixture\Project\ExampleEvent::$items is never read',
        'Property Fixture\Project\ExampleEvent::$items is never written',
        'Property Fixture\Project\ExampleEvent::$payload is never read',
        'Unused Fixture\Project\ConcreteNamedEvent::getName',
        'Unused Fixture\Project\ExampleEvent::getValue',
        'Unused Fixture\Project\NamedEvent::getName',
        'Unused Fixture\Project\NullsafeEvent::getValue',
    ];

    // Reported only while markExtbaseModels is off and markFluidAccess hides the getters it matches by name.
    public const DEAD_WITHOUT_EXTBASE_MODELS = [
        'Property Fixture\Project\Post::$published is never read',
        'Property Fixture\Project\Post::$published is never written',
        'Property Fixture\Project\Post::$tags is never read',
        'Property Fixture\Project\Post::$tags is never written',
        'Property Fixture\Project\Post::$title is never written',
        'Unused Fixture\Project\AbstractMessage::setSubject',
        'Unused Fixture\Project\EmailMessage::setSubject',
        'Unused Fixture\Project\Notification::setRecipients',
        'Unused Fixture\Project\Notification::setTemplate',
        'Unused Fixture\Project\Post::addTag',
        'Unused Fixture\Project\Post::removeTag',
        'Unused Fixture\Project\Post::setTitle',
    ];

    public const FLUID_ACCESS = [
        'Property Fixture\Project\FluidRecord::$identifier is never read',
        'Unused Fixture\Project\FluidRecord::getAuthor',
        'Unused Fixture\Project\FluidRecord::getSubtitle',
        'Unused Fixture\Project\FluidRecord::getSummary',
        'Unused Fixture\Project\FluidRecord::getTitle',
        'Unused Fixture\Project\FluidRecord::hasTags',
        'Unused Fixture\Project\FluidRecord::isPublished',
        'Unused Fixture\Project\FluidRecord::isVisible',
        'Unused Fixture\Project\NotAModel::getTitle',
    ];

    public const CONTAINER_CALLS = [
        'Unused Fixture\Project\EventEmitter::__construct',
        'Unused Fixture\Project\ExampleController::__construct',
        'Unused Fixture\Project\ExampleRepository::initializeObject',
        'Unused Fixture\Project\ExampleRepository::injectConnectionPool',
    ];
}
