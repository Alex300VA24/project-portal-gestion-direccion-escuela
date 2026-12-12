<?php
namespace App\Modules\GestionHorarios\Livewire;
use App\Modules\GestionHorarios\Services\PlanificacionSedes;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
final class DocentesRecursos extends Component {
    public bool $formulario=false;
    public string $documento='', $nombres='', $paterno='', $materno='', $sexo='', $codigo='', $departamento='', $mensaje='';
    public function boot(): void { PlanificacionSedes::administrar(auth()->user()); }
    public function nuevo(): void { $this->resetValidation(); $this->formulario=true; }
    public function cancelar(): void { $this->reset('formulario','documento','nombres','paterno','materno','sexo','codigo','departamento'); $this->resetValidation(); }
    public function guardar(): void {
        $this->validate(['documento'=>'required|digits:8','nombres'=>'required|string|max:100','paterno'=>'required|string|max:100','materno'=>'nullable|string|max:100','sexo'=>'required|in:M,F','codigo'=>'required|string|max:30','departamento'=>'required|integer|min:1']);
        try { DB::transaction(function(){
            abort_unless(DB::table('core.departamento_academico')->where('id_departamento',(int)$this->departamento)->exists(),422);
            $p=DB::table('core.persona')->where('tipo_documento','DNI')->where('numero_documento',$this->documento)->lockForUpdate()->first();
            if($p){
                if(DB::table('core.docente')->where('id_persona',$p->id_persona)->exists()) throw ValidationException::withMessages(['documento'=>'La persona ya está registrada como docente.']);
                if(mb_strtolower(trim($p->nombres.' '.$p->apellido_paterno.' '.$p->apellido_materno))!==mb_strtolower(trim($this->nombres.' '.$this->paterno.' '.$this->materno))) throw ValidationException::withMessages(['documento'=>'Los nombres no coinciden con la persona existente.']);
                $id=$p->id_persona;
            } else { $id=DB::table('core.persona')->insertGetId(['tipo_documento'=>'DNI','numero_documento'=>$this->documento,'nombres'=>trim($this->nombres),'apellido_paterno'=>trim($this->paterno),'apellido_materno'=>trim($this->materno)?:null,'sexo'=>$this->sexo],'id_persona'); }
            if(DB::table('core.docente')->where('codigo_docente',trim($this->codigo))->exists()) throw ValidationException::withMessages(['codigo'=>'El código docente ya existe.']);
            DB::table('core.docente')->insert(['id_persona'=>$id,'codigo_docente'=>trim($this->codigo),'id_departamento'=>(int)$this->departamento,'estado'=>'ACTIVO']);
        }); } catch(\Illuminate\Database\QueryException $e){ report($e); $this->addError('registro','No se pudo registrar el docente. Revise los datos institucionales.'); return; }
        $this->cancelar(); $this->mensaje='Docente registrado.';
    }
    public function render(){
        $docentes=DB::table('core.docente as d')->join('core.persona as p','p.id_persona','=','d.id_persona')->orderBy('p.apellido_paterno')->get(['d.id_docente','d.codigo_docente','d.estado','p.nombres','p.apellido_paterno','p.apellido_materno']);
        $departamentos=DB::table('core.departamento_academico')->orderBy('nombre')->get(['id_departamento','nombre']);
        return view('modules.gestion-horarios.docentes-recursos',compact('docentes','departamentos'));
    }
}
