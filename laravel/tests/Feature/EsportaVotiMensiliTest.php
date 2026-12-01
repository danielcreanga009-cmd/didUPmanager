<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Tests\TestCase;

class EsportaVotiMensiliTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('voti');
        Schema::dropIfExists('materie');

        Schema::create('materie', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->boolean('fa_media');
        });

        Schema::create('voti', function (Blueprint $table) {
            $table->id();
            $table->foreignId('materia_id');
            $table->date('data');
            $table->string('voto_argo_id');
            $table->string('commento');
            $table->decimal('valore', 3, 1);
            $table->timestamps();
        });
    }

    public function test_esporta_i_voti_del_mese_scelto_con_formule_excel(): void
    {
        $utente = $this->creaUtenteAutenticato();
        DB::table('materie')->insert([
            'nome' => 'Matematica',
            'fa_media' => true,
        ]);

        DB::table('voti')->insert([
            [
                'materia_id' => 1,
                'data' => '2026-10-01',
                'voto_argo_id' => 'voto-775',
                'commento' => '',
                'valore' => 7.75,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'materia_id' => 1,
                'data' => '2026-10-02',
                'voto_argo_id' => 'voto-785',
                'commento' => '',
                'valore' => 7.85,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'materia_id' => 1,
                'data' => '2026-10-03',
                'voto_argo_id' => 'voto-815',
                'commento' => '',
                'valore' => 8.15,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'materia_id' => 1,
                'data' => '2026-10-04',
                'voto_argo_id' => 'voto-825',
                'commento' => '',
                'valore' => 8.25,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'materia_id' => 1,
                'data' => '2026-10-05',
                'voto_argo_id' => 'voto-915',
                'commento' => '',
                'valore' => 9.15,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'materia_id' => 1,
                'data' => '2026-10-06',
                'voto_argo_id' => 'voto-985',
                'commento' => '',
                'valore' => 9.85,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'materia_id' => 1,
                'data' => '2026-11-02',
                'voto_argo_id' => 'voto-altro-mese',
                'commento' => '',
                'valore' => 10,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $response = $this->actingAs($utente)->get('/voti/esporta/mensile?mese=2026-10');

        $response->assertOk()->assertDownload('voti-2026-10.xlsx');

        $percorsoFile = tempnam(sys_get_temp_dir(), 'voti-mensili-');
        file_put_contents($percorsoFile, $response->streamedContent());

        $foglio = IOFactory::load($percorsoFile)->getActiveSheet();

        $this->assertSame('Matematica', $foglio->getCell('B5')->getValue());
        $this->assertSame(7.75, $foglio->getCell('C5')->getValue());
        $this->assertSame('8-', $foglio->getCell('D5')->getCalculatedValue());
        $this->assertSame('8-', $foglio->getCell('D6')->getCalculatedValue());
        $this->assertSame('8+', $foglio->getCell('D7')->getCalculatedValue());
        $this->assertSame('8+', $foglio->getCell('D8')->getCalculatedValue());
        $this->assertSame('9+', $foglio->getCell('D9')->getCalculatedValue());
        $this->assertSame('10-', $foglio->getCell('D10')->getCalculatedValue());
        $this->assertSame(4, $foglio->getCell('E5')->getCalculatedValue());
        $this->assertSame(4, $foglio->getCell('E6')->getCalculatedValue());
        $this->assertSame(4, $foglio->getCell('E7')->getCalculatedValue());
        $this->assertSame(4, $foglio->getCell('E8')->getCalculatedValue());
        $this->assertSame(6, $foglio->getCell('E9')->getCalculatedValue());
        $this->assertSame(8, $foglio->getCell('E10')->getCalculatedValue());
        $this->assertSame(30, $foglio->getCell('F4')->getCalculatedValue());
        $this->assertFalse($foglio->getShowGridlines());
        $this->assertSame('1E3A5F', $foglio->getStyle('A1')->getFill()->getStartColor()->getRGB());
        $this->assertSame(Alignment::HORIZONTAL_CENTER, $foglio->getStyle('A3')->getAlignment()->getHorizontal());
        $this->assertSame(Alignment::HORIZONTAL_RIGHT, $foglio->getStyle('E5')->getAlignment()->getHorizontal());
        $this->assertSame('A3:F10', $foglio->getAutoFilter()->getRange());

        unlink($percorsoFile);
    }

    public function test_rifiuta_un_mese_non_valido(): void
    {
        $utente = $this->creaUtenteAutenticato();

        $this->actingAs($utente)
            ->get('/voti/esporta/mensile?mese=ottobre')
            ->assertUnprocessable();
    }

    public function test_applica_la_tabella_prezzi_completa(): void
    {
        $utente = $this->creaUtenteAutenticato();
        DB::table('materie')->insert([
            'nome' => 'Italiano',
            'fa_media' => true,
        ]);

        foreach ([3.5, 4.5, 5.5, 5.75, 6.5] as $indice => $valore) {
            DB::table('voti')->insert([
                'materia_id' => 1,
                'data' => '2026-10-'.str_pad((string) ($indice + 1), 2, '0', STR_PAD_LEFT),
                'voto_argo_id' => "voto-tabella-{$indice}",
                'commento' => '',
                'valore' => $valore,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $response = $this->actingAs($utente)->get('/voti/esporta/mensile?mese=2026-10');
        $percorsoFile = tempnam(sys_get_temp_dir(), 'voti-mensili-');
        file_put_contents($percorsoFile, $response->streamedContent());

        $foglio = IOFactory::load($percorsoFile)->getActiveSheet();

        $this->assertSame(-8, $foglio->getCell('E5')->getCalculatedValue());
        $this->assertSame(-7, $foglio->getCell('E6')->getCalculatedValue());
        $this->assertSame(-5, $foglio->getCell('E7')->getCalculatedValue());
        $this->assertSame(-4, $foglio->getCell('E8')->getCalculatedValue());
        $this->assertSame(-3, $foglio->getCell('E9')->getCalculatedValue());
        $this->assertSame(-27, $foglio->getCell('F4')->getCalculatedValue());

        unlink($percorsoFile);
    }

    private function creaUtenteAutenticato(): User
    {
        $utente = new User;
        $utente->id = 1;

        return $utente;
    }
}
