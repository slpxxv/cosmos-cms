<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Block;

/**
 * The texts that the scripts of the administration show, by their English text. A script
 * cannot call __(), so each one is written out here; a test compares the two lists.
 */
final class ScriptTexts
{
    /** @return array<string, string> the texts of builder.js */
    public static function builder(): array
    {
        return [
            ':name: position :position of :total' => __(':name: position :position of :total'),
            'Added: :what' => __('Added: :what'),
            'Moved: :what' => __('Moved: :what'),
            'Deleted: :name. Undo brings it back.' => __('Deleted: :name. Undo brings it back.'),
            'Drag onto the page, or click to add' => __('Drag onto the page, or click to add'),
            'The module of this element is disabled' => __('The module of this element is disabled'),
            'Empty' => __('Empty'),
            'Changed. Close Page Builder and save the page to publish.' => __('Changed. Close Page Builder and save the page to publish.'),
            'Name' => __('Name'),
            'Shown in the structure. A theme may use it in the menu.' => __('Shown in the structure. A theme may use it in the menu.'),
            'Anchor' => __('Anchor'),
            'The part of the address after "#". Unique on the page.' => __('The part of the address after "#". Unique on the page.'),
            'Name and anchor' => __('Name and anchor'),
            'Close settings' => __('Close settings'),
            'Up' => __('Up'),
            'Down' => __('Down'),
            'Duplicate' => __('Duplicate'),
            'Hide' => __('Hide'),
            'Show' => __('Show'),
            'Delete' => __('Delete'),
            'The module of this element is disabled. The page cannot be saved until it is enabled or the element is deleted.' => __('The module of this element is disabled. The page cannot be saved until it is enabled or the element is deleted.'),
            'No' => __('No'),
            'Yes' => __('Yes'),
            'Clear' => __('Clear'),
            'Not set' => __('Not set'),
            'https://… then Enter' => __('https://… then Enter'),
            'Link address' => __('Link address'),
            'Edit HTML' => __('Edit HTML'),
            'Bold' => __('Bold'),
            'Italic' => __('Italic'),
            'Heading' => __('Heading'),
            'Paragraph' => __('Paragraph'),
            'List' => __('List'),
            'Numbered list' => __('Numbered list'),
            'Link' => __('Link'),
            'Clear formatting' => __('Clear formatting'),
            'Loading…' => __('Loading…'),
            'The media library has no images yet.' => __('The media library has no images yet.'),
            'Upload an image' => __('Upload an image'),
            'Uploading…' => __('Uploading…'),
            'The file was not accepted. Use JPEG, PNG, WebP or GIF within the size limit.' => __('The file was not accepted. Use JPEG, PNG, WebP or GIF within the size limit.'),
            'Uploading failed.' => __('Uploading failed.'),
            'The images could not be loaded.' => __('The images could not be loaded.'),
            'You were signed out. Sign in in another tab, then try again.' => __('You were signed out. Sign in in another tab, then try again.'),
            'The preview could not be drawn.' => __('The preview could not be drawn.'),
            'Page preview' => __('Page preview'),
            'Drag elements here' => __('Drag elements here'),
            'Drag to move' => __('Drag to move'),
            'Settings' => __('Settings'),
            'Select: :name' => __('Select: :name'),
            'Add: :name' => __('Add: :name'),
            'Move up' => __('Move up'),
            'Move down' => __('Move down'),
            'The server returned an error.' => __('The server returned an error.'),
            'Template name' => __('Template name'),
            'Give the template a name.' => __('Give the template a name.'),
            'Template ":name" was saved.' => __('Template ":name" was saved.'),
            'Save as Template' => __('Save as Template'),
            'Cancel' => __('Cancel'),
            'Save' => __('Save'),
            'Close' => __('Close'),
            'Apply Template' => __('Apply Template'),
            'The template replaces everything on the page. Undo brings it back.' => __('The template replaces everything on the page. Undo brings it back.'),
            'There are no templates yet. Build a page and choose Save as Template.' => __('There are no templates yet. Build a page and choose Save as Template.'),
            'Really delete?' => __('Really delete?'),
            'Elements: :count' => __('Elements: :count'),
            'Apply' => __('Apply'),
            'Applied: :name' => __('Applied: :name'),
            'Not saved. :error' => __('Not saved. :error'),
            ':name is visible' => __(':name is visible'),
            ':name is hidden' => __(':name is hidden'),
        ];
    }

    /** @return array<string, string> the texts of page.js */
    public static function page(): array
    {
        return [
            'Now :count.' => __('Now :count.'),
            'Page title' => __('Page title'),
            'Without a description the search engine picks a fragment of the page.' => __('Without a description the search engine picks a fragment of the page.'),
            'This page asks search engines not to list it.' => __('This page asks search engines not to list it.'),
        ];
    }
}
