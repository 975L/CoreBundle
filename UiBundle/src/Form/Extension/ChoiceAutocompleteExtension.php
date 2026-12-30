<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form\Extension;

use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\ChoiceList\View\ChoiceGroupView;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;

// One rule by list size for select or TomSelect on every ChoiceType, overriding EasyAdmin, except remote-fed lists
class ChoiceAutocompleteExtension extends AbstractTypeExtension
{
    // Below this count a native <select> is faster and keeps the empty option, which TomSelect drops
    public const AUTOCOMPLETE_THRESHOLD = 10;

    public static function getExtendedTypes(): iterable
    {
        return [ChoiceType::class];
    }

    // Applied on the view rather than on the options: a choice list loaded lazily (EntityType, any choice_loader) only knows how long it is once built
    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        if (!$this->isOurs($view)) {
            return;
        }

        // A list taking typed values too always gets it, however short: a native select has nowhere to type one (see LinkTargetType)
        if ('true' === ($view->vars['attr']['data-ea-autocomplete-allow-item-create'] ?? null)) {
            $view->vars['attr']['data-ea-widget'] = 'ea-autocomplete';

            return;
        }

        // A multiple choice always gets it, however short: the widget renders removable tags, where a native multi-select asks for ctrl+click and shows one cramped scrolling box
        if (true !== ($view->vars['multiple'] ?? false) && $this->countChoices($view->vars['choices'] ?? []) < self::AUTOCOMPLETE_THRESHOLD) {
            // Removed, not merely left unset: below the threshold the rule is that there is no search box, and EasyAdmin has already put one there
            unset($view->vars['attr']['data-ea-widget']);

            return;
        }

        $view->vars['attr']['data-ea-widget'] = 'ea-autocomplete';
    }

    // Whether this view is one this rule has any say over
    private function isOurs(FormView $view): bool
    {
        // Radios and checkboxes are a layout of their own, with no select to turn into anything
        if (true === ($view->vars['expanded'] ?? false)) {
            return false;
        }

        $attr = $view->vars['attr'] ?? [];

        // Remote autocompletes keep the widget, detected by the attribute being present even when null
        if (\array_key_exists('data-ea-autocomplete-endpoint-url', $attr)) {
            return false;
        }

        // Other widget names are left alone, but not "ea-autocomplete", which EasyAdmin writes on every non-expanded choice
        $widget = $attr['data-ea-widget'] ?? null;

        return null === $widget || 'ea-autocomplete' === $widget;
    }

    // Counts the options a list holds, a grouped one (<optgroup>) counting its own rather than itself
    private function countChoices(array $choices): int
    {
        $count = 0;
        foreach ($choices as $choice) {
            $count += $choice instanceof ChoiceGroupView ? $this->countChoices($choice->choices) : 1;
        }

        return $count;
    }
}
