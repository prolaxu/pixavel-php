<?php

namespace Pixavel\Tests\Samples;

use Pixavel\Enums\Tone;
use Pixavel\Node;
use Pixavel\Page;
use Pixavel\Ui;

/** The short way to write a page: a form that makes a contact, or changes one it is given. */
class ContactPage extends Page
{
    public string $permission = 'contacts.edit';

    public string $fill = 'api/contacts/{{params.id}}';

    public bool $confirmLeave = true;

    public function body(): array
    {
        return [
            Ui::field('name')->required()->max(60),
            Ui::email()->clearable(),
            Ui::select('kind', ['person' => 'Person', 'company' => 'Company'])->default('person'),
            Ui::number('vat_number')->required()->showIf('kind', 'company'),
            Ui::lookup('town_id', 'api/towns'),
            Ui::toggle('is_active')->default(true),
        ];
    }

    public function actions(): array
    {
        return [
            Ui::button('Delete', 'text', tone: Tone::Danger)->showIf('params.id')
                ->ask('Delete this contact?', danger: true)
                ->delete('api/contacts/{{params.id}}')->success('Deleted')->back(),
        ];
    }

    public function footer(): ?Node
    {
        return Ui::submit('Save', 'api/contacts', with: ['id' => '{{params.id}}'])->success('Saved')->back();
    }
}
