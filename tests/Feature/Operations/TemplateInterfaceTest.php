<?php

namespace Tests\Feature\Operations;

use App\Application\Messaging\Templates;
use App\Livewire\Messaging\TemplateLibrary;
use App\Models\TemplateVersion;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\OperationsTestCase;

class TemplateInterfaceTest extends OperationsTestCase
{
    public function test_template_page_is_protected_and_has_dedicated_navigation(): void
    {
        $this->get('/workspace/templates')->assertRedirect('/login');
        $this->signIn($this->actor, $this->tenant);
        $this->get('/workspace/templates')->assertOk()->assertSee('Templates de mensagens')->assertSee('Pré-visualização')->assertSee('SIMULAÇÃO');
    }

    public function test_template_preview_filters_and_escapes_html(): void
    {
        $row = $this->definition();
        $row['components'][0]['text'] = '<script>unsafe</script> {{1}}';
        $this->fakeHttp(['*' => Http::response(['data' => [$row]])]);
        app(Templates::class)->sync($this->sender);
        $this->signIn($this->actor, $this->tenant);
        app(TenantContext::class)->set($this->tenant->id);
        Livewire::test(TemplateLibrary::class)->call('select', $this->template->public_id)->assertSee('&lt;script&gt;', false)->assertDontSee('<script>unsafe</script>', false)->set('category', 'MARKETING')->assertDontSee('Ver modelo');
    }

    public function test_rejection_reason_changes_create_immutable_versions(): void
    {
        $row = $this->definition('REJECTED');
        $row['rejected_reason'] = 'INCORRECT_CATEGORY';
        $this->fakeHttp(['*' => Http::response(['data' => [$row]])]);
        app(Templates::class)->sync($this->sender);
        $this->assertSame('INCORRECT_CATEGORY', TemplateVersion::latest('id')->firstOrFail()->rejection_reason);
        $row['rejected_reason'] = 'INVALID_FORMAT';
        $this->fakeHttp(['*' => Http::response(['data' => [$row]])]);
        app(Templates::class)->sync($this->sender);
        $this->assertSame(3, TemplateVersion::count());
        $this->assertSame('INCORRECT_CATEGORY', TemplateVersion::where('revision', 2)->firstOrFail()->rejection_reason);
    }

    public function test_marketing_creation_includes_positional_examples_and_stays_simulated(): void
    {
        $this->fakeHttp(['*' => Http::response(['id' => '676767', 'status' => 'PENDING'])]);
        $operation = app(Templates::class)->create($this->sender, ['name' => 'nova_oferta', 'language' => 'pt_PT', 'category' => 'MARKETING', 'body' => 'Olá {{1}}', 'examples' => ['Ana']]);
        $this->assertSame('accepted', $operation->state);
        Http::assertSent(fn ($request) => $request['category'] === 'MARKETING' && $request['components'][0]['example']['body_text'] === [['Ana']]);
    }

    public function test_malformed_variables_are_refused_before_any_provider_request(): void
    {
        Http::assertNothingSent();
        try {
            app(Templates::class)->create($this->sender, ['name' => 'bad_variables', 'language' => 'pt_PT', 'body' => 'Olá {{2}}', 'examples' => ['Ana']]);
            $this->fail();
        } catch (HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }
        Http::assertNothingSent();
    }

    public function test_operator_without_channel_grant_cannot_read_template_preview(): void
    {
        $u = $this->member();
        $this->signIn($u, $this->tenant);
        app(TenantContext::class)->set($this->tenant->id);
        $this->expectException(ModelNotFoundException::class);
        Livewire::test(TemplateLibrary::class)->call('select', $this->template->public_id);
    }

    public function test_viewer_cannot_open_creation_form_even_via_livewire_action(): void
    {
        $u = $this->member('viewer');
        $this->signIn($u, $this->tenant);
        app(TenantContext::class)->set($this->tenant->id);
        Livewire::test(TemplateLibrary::class)->call('begin')->assertForbidden();
    }
}
