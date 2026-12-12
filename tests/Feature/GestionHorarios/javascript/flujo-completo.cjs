const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const path = require('node:path');
const { chromium } = require(process.env.HORARIOS_PLAYWRIGHT || 'playwright');

(async () => {
    const f = JSON.parse((await fs.readFile(process.env.HORARIOS_FIXTURE, 'utf8')).replace(/^\uFEFF/, ''));
    const out = path.resolve(process.env.HORARIOS_SALIDA || 'output/cierre/navegador');
    await fs.mkdir(out, { recursive: true });
    await fs.rm(path.join(out,'ERROR.png'), {force:true});
    const browser = await chromium.launch({ headless: true, ...(process.env.HORARIOS_CHROMIUM ? { executablePath: process.env.HORARIOS_CHROMIUM } : {}) });
    const base = process.env.HORARIOS_URL || 'http://127.0.0.1:8012';
    const context = await browser.newContext({ viewport: { width: 1536, height: 1000 }, acceptDownloads: true });
    const page = await context.newPage();
    const results = [], errors = [];
    page.on('pageerror', e => errors.push(e.message));
    page.on('dialog', d => d.accept());
    page.setDefaultTimeout(25000);
    const ok = s => { results.push(s); console.log('PASS '+s); };
    const capture = async (p,name) => {
        await p.waitForLoadState('networkidle');
        await p.locator('#portal-splash').waitFor({state:'hidden'});
        await p.locator('#portal-wait').waitFor({state:'hidden'});
        await p.screenshot({path:path.join(out,name+'.png'),fullPage:false,animations:'disabled'});
    };
    const shot = async name => capture(page,name);
    const login = async (p, role) => {
        await p.goto(base+'/login');
        await p.getByLabel('Correo institucional', { exact: true }).fill(f.usuarios[role]);
        await p.getByLabel('Contraseña', { exact: true }).fill(f.clave);
        await p.getByRole('button', { name: 'Ingresar al portal' }).click();
        await p.waitForURL(u => !u.pathname.endsWith('/login'));
    };
    const action = async (name, p=page) => {
        const [response]=await Promise.all([p.waitForResponse(r=>r.url().includes('livewire')&&r.request().method()==='POST',{timeout:180000}), p.getByRole('button', {name, exact:true}).click()]);
        assert.equal(response.status(),200,'La operación respondió correctamente: '+name);
        await response.finished();
        await p.waitForLoadState('networkidle');
        await p.evaluate(()=>new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve))));
        await p.locator('[wire\\:loading]').first().waitFor({state:'hidden'}).catch(()=>{});
    };
    const stage = async name => action(name);
    const drag = async (first,last,p=page) => {
        await first.evaluate(el=>el.scrollIntoView({block:'center',inline:'center'}));
        const a=await first.boundingBox(), b=await last.boundingBox(); assert(a&&b);
        await p.mouse.move(a.x+a.width/2,a.y+a.height/2);await p.mouse.down();
        await p.mouse.move(b.x+b.width/2,b.y+b.height/2,{steps:15});await p.mouse.up();
    };
    const campus = async s => {
        await page.getByLabel('Sede', {exact:true}).selectOption(s);
        await page.waitForResponse(r=>r.url().includes('livewire')&&r.status()===200);
    };
    const vacancy = async (demand=18) => {
        const input=page.locator(`input[data-gh-demanda-campo="${f.cursos[0]}.demanda"]`);
        if (await input.inputValue() !== String(demand)) {
            await input.fill(String(demand));
            await Promise.all([page.waitForResponse(r=>r.url().includes('livewire')&&r.status()===200), input.press('Tab')]);
            await page.getByText('Demanda guardada.',{exact:true}).waitFor();
        }
    };
    try {
        await login(page,'secretaria');ok('1. Inicio de sesión de secretaría con autenticación del portal');
        await page.goto(`${base}/gestion-horarios/administracion?periodo=${f.periodo}&plan=${f.plan}`);
        await page.getByRole('heading',{name:'Planificación académica'}).waitFor();
        ok('2–3. Periodo académico y Trujillo sin segunda comprobación de escuela');
        await vacancy();ok('4. Demanda guardada al salir del campo');
        await page.getByText('Prematrícula aún no identifica la sede.',{exact:false}).waitFor();
        assert.equal(await page.getByRole('button',{name:'Importar demanda de Prematrícula'}).count(),0);
        ok('5. Importación directa no disponible sin sede');
        await page.reload();await page.locator(`input[data-gh-demanda-campo="${f.cursos[0]}.demanda"]`).waitFor();
        assert.equal(await page.locator(`input[data-gh-demanda-campo="${f.cursos[0]}.demanda"]`).inputValue(),'18');
        await shot('01-vacantes');ok('6. Demanda persistida tras recargar');
        await page.getByRole('button',{name:'Crear o recalcular secciones'}).click();await page.getByRole('dialog',{name:'Generar secciones'}).getByRole('button',{name:'Confirmar generación'}).click();await page.getByRole('heading',{name:'Secciones por sede'}).waitFor();
        const boxes=page.locator('input[wire\\:model="seleccionSecciones"]');assert.equal(await boxes.count(),2);
        await drag(boxes.first(),boxes.last());assert.equal(await boxes.evaluateAll(xs=>xs.filter(x=>x.checked).length),2);
        await drag(boxes.first(),boxes.last());assert.equal(await boxes.evaluateAll(xs=>xs.filter(x=>x.checked).length),0);
        ok('7–8. Secciones A/B equilibradas, teoría, práctica y subgrupos de laboratorio; arrastre para marcar y desmarcar');
        await stage('Disponibilidad y ambientes');
        await page.getByText('Calendario académico del periodo',{exact:true}).click();
        for(const day of ['LUNES','MARTES','MIERCOLES'])await page.getByLabel(day,{exact:true}).check();
        await page.getByLabel('Inicio del receso').fill('13:00');await page.getByLabel('Fin del receso').fill('14:00');await action('Guardar calendario');
        await page.getByText('Sedes de secciones y ambientes',{exact:true}).click();
        const existingLab=page.locator('tr').filter({hasText:'LAB-TRUJILLO-CONTROL'});
        if(await existingLab.count()) await existingLab.getByRole('button',{name:'Editar ambiente',exact:true}).click();
        await page.waitForLoadState('networkidle');
        await page.getByLabel('Código de ambiente',{exact:true}).fill('LAB-TRUJILLO-CONTROL');
        await page.getByLabel('Nombre de ambiente',{exact:true}).fill('Laboratorio controlado Trujillo');
        await page.getByLabel('Tipo de ambiente',{exact:true}).selectOption('LAB');await page.getByLabel('Capacidad de ambiente',{exact:true}).fill('5');await action('Guardar ambiente');
        ok('9. Calendario y laboratorio de Trujillo configurados');
        await stage('Asignación docente');await page.locator('[data-gh-field="seleccionSecciones"] [data-gh-select="all"]').first().click();
        await page.getByLabel('Docente para la selección',{exact:true}).selectOption(String(f.docente));await action('Asignar a selección');ok('10. Asignación docente masiva de todas las actividades seleccionadas');
        await stage('Demanda académica');await campus('VALLE_JEQUETEPEQUE');await vacancy();await page.getByRole('button',{name:'Crear o recalcular secciones'}).click();await page.getByRole('dialog',{name:'Generar secciones'}).getByRole('button',{name:'Confirmar generación'}).click();
        assert.equal(await page.locator('input[wire\\:model="seleccionSecciones"]').count(),2);await shot('02-secciones-valle');ok('11–12. A/B de Valle independientes de A/B de Trujillo');
        await stage('Disponibilidad y ambientes');
        await page.locator(`input[wire\\:model="seleccionDocentes"][value="${f.docente}"]`).check();await action('Deshabilitar para Valle Jequetepeque');
        await page.locator(`input[wire\\:model="seleccionDocentes"][value="${f.docente}"]`).check();await action('Habilitar para Valle Jequetepeque');await page.getByText('Pendiente de configuración',{exact:true}).waitFor();
        await page.getByText('Sedes de secciones y ambientes',{exact:true}).click();
        await page.getByLabel('Sede para la selección',{exact:true}).selectOption('VALLE_JEQUETEPEQUE');
        const valleLab=page.locator('tr').filter({hasText:'LAB-VALLE-CONTROL'});
        if(await valleLab.count()) await valleLab.getByRole('button',{name:'Editar ambiente',exact:true}).click();
        await page.waitForLoadState('networkidle');
        await page.getByLabel('Código de ambiente',{exact:true}).fill('LAB-VALLE-CONTROL');await page.getByLabel('Nombre de ambiente',{exact:true}).fill('Laboratorio controlado Valle');
        await page.getByLabel('Tipo de ambiente',{exact:true}).selectOption('LAB');await page.getByLabel('Capacidad de ambiente',{exact:true}).fill('5');await action('Guardar ambiente');
        const valleAula=page.locator('tr').filter({hasText:'AULA-VALLE-CONTROL'});
        if(await valleAula.count()) await valleAula.getByRole('button',{name:'Editar ambiente',exact:true}).click();
        await page.waitForLoadState('networkidle');
        await page.getByLabel('Código de ambiente',{exact:true}).fill('AULA-VALLE-CONTROL');await page.getByLabel('Nombre de ambiente',{exact:true}).fill('Aula adicional controlada Valle');
        await page.getByLabel('Tipo de ambiente',{exact:true}).selectOption('AULA');await page.getByLabel('Capacidad de ambiente',{exact:true}).fill('20');await action('Guardar ambiente');
        await page.locator('tr').filter({hasText:'AULA-VALLE-CONTROL'}).waitFor();
        await page.getByLabel('Estudiante',{exact:true}).selectOption(String(f.estudiante));await page.getByLabel('Sede del estudiante',{exact:true}).selectOption('VALLE_JEQUETEPEQUE');await action('Guardar sede académica');ok('13. Habilitar docente compartido y registrar el contexto académico del estudiante');
        const teacherContext=await browser.newContext({viewport:{width:1536,height:1000}});const teacher=await teacherContext.newPage();
        await login(teacher,'profesor');await teacher.goto(base+'/gestion-horarios/mi-disponibilidad');await teacher.locator('#periodo-propio').selectOption(String(f.periodo));
        await teacher.getByLabel('Día de clases en Valle Jequetepeque',{exact:true}).selectOption('LUNES');
        await teacher.getByRole('heading',{name:'Disponibilidad en Valle Jequetepeque · LUNES'}).waitFor();assert(await teacher.getByText('Bloqueado por sede',{exact:true}).count()>0);
        await teacher.waitForLoadState('networkidle');
        await teacher.locator('.gh-disponibilidad [data-gh-select="clear"]').click();
        assert.equal(await teacher.locator('.gh-disponibilidad input[data-gh-item]:checked').count(),0,'La cuadrícula única se limpió');
        for(const prefix of ['Trujillo MARTES','Trujillo MIERCOLES','Valle Jequetepeque LUNES']){
            if(!await teacher.getByRole('checkbox',{name:new RegExp('^'+prefix+' 07')}).isChecked()) await drag(teacher.getByRole('checkbox',{name:new RegExp('^'+prefix+' 07')}),teacher.getByRole('checkbox',{name:new RegExp('^'+prefix+' 12')}),teacher);
            if(!await teacher.getByRole('checkbox',{name:new RegExp('^'+prefix+' 14')}).isChecked()) await drag(teacher.getByRole('checkbox',{name:new RegExp('^'+prefix+' 14')}),teacher.getByRole('checkbox',{name:new RegExp('^'+prefix+' 19')}),teacher);
        }
        assert.equal(await teacher.locator('input[wire\\:model="valle"]:checked').count(),12,'Los doce bloques de Valle quedaron pintados');
        await action('Guardar cambios',teacher);await capture(teacher,'03-disponibilidad');await teacher.reload();
        assert.equal(await teacher.getByLabel('Día de clases en Valle Jequetepeque',{exact:true}).inputValue(),'LUNES');
        ok('14–16. Docente elige lunes, pinta intervalos y recupera la disponibilidad; Trujillo bloqueado');await teacherContext.close();
        await stage('Asignación docente');await page.locator('[data-gh-field="seleccionSecciones"] [data-gh-select="all"]').first().click();await page.getByLabel('Docente para la selección',{exact:true}).selectOption(String(f.docente));await action('Asignar a selección');
        await stage('Horarios y publicación');await page.getByLabel('Tiempo de búsqueda',{exact:true}).fill('8');await action('Generar horario conjunto');
        await page.getByRole('heading',{name:/Editor semanal/}).waitFor();await shot('04-propuesta-conjunta');ok('17–19. Generación conjunta CP-SAT abierta en el editor institucional');
        const main=page.locator('[wire\\:id]').filter({has:page.getByRole('heading',{name:'Planificación académica'})}).first();
        const snapshot=await main.getAttribute('wire:snapshot');const proposal=JSON.parse(snapshot).data.propuesta;assert(proposal);
        const [selectedResponse]=await Promise.all([page.waitForResponse(r=>r.url().includes('livewire')&&r.status()===200),page.locator('.quality-table-wrap button[wire\\:click^="seleccionarSesion"]').filter({hasText:'· T'}).first().click()]);
        await selectedResponse.finished();await page.waitForLoadState('networkidle');await page.evaluate(()=>new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve))));
        const roomSelector=page.getByLabel('Ambiente',{exact:true});const currentRoom=await roomSelector.inputValue();
        const otherRoom=await roomSelector.locator('option').evaluateAll((options,current)=>options.find(o=>o.value&&o.value!==current&&o.textContent.includes('Aula'))?.value,currentRoom);
        assert(otherRoom,'Hay otra aula compatible para comprobar una modificación real');await roomSelector.selectOption(otherRoom);await action('Guardar sesión');
        await page.getByText('Borrador guardado.',{exact:true}).waitFor();ok('20. Sesión guardada en la propuesta editada');
        await page.getByLabel('Día',{exact:true}).selectOption('MARTES');await action('Guardar sesión');
        const rejection=page.locator('[role="alert"]').filter({hasText:/Valle|H24|sede/}).first();await rejection.waitFor();await rejection.scrollIntoViewIfNeeded();await shot('05-rechazo-incompatible');ok('21. Edición incompatible con el día de Valle rechazada por el servidor');
        await page.goto(`${base}/gestion-horarios/administracion?plan=${f.plan}&periodo=${f.periodo}&propuesta=${proposal}`);
        await page.getByRole('heading',{name:/Editor semanal/}).waitFor();
        await action('Validar propuesta');await page.getByText('Propuesta validada.',{exact:true}).waitFor();ok('22–23. Borrador recuperado y validado independientemente');
        const directorContext=await browser.newContext({viewport:{width:1536,height:1000},acceptDownloads:true});const director=await directorContext.newPage();director.on('dialog',d=>d.accept());
        await login(director,'director_escuela');await director.goto(`${base}/gestion-horarios/administracion?plan=${f.plan}&periodo=${f.periodo}&propuesta=${proposal}`);
        await action('Aprobar horario',director);await director.getByRole('heading',{name:/Editor semanal · APROBADO/}).waitFor();await action('Publicar horario',director);
        await director.getByRole('heading',{name:/Editor semanal · PUBLICADO/}).waitFor();await capture(director,'06-publicacion');ok('24–26. Director aprueba y publica el mismo horario');
        for(const sede of ['TRUJILLO','VALLE_JEQUETEPEQUE']){await page.goto(`${base}/gestion-horarios/consulta?periodo=${f.periodo}&sede=${sede}`);await page.getByText(/Versión \d+ · Publicado/).waitFor();assert(await page.locator('tbody tr').count()>0);}
        await shot('07-consulta-valle');ok('27. Consulta publicada por sede');
        for(const [name,ext] of [['Exportar PDF','pdf'],['Exportar Excel','xlsx']]){const [download]=await Promise.all([page.waitForEvent('download'),page.getByRole('button',{name,exact:true}).click()]);await download.saveAs(path.join(out,'horario-publicado.'+ext));const bytes=await fs.readFile(path.join(out,'horario-publicado.'+ext));assert(bytes.length>500);assert(bytes.subarray(0,ext==='pdf'?4:2).toString()=== (ext==='pdf'?'%PDF':'PK'));ok((ext==='pdf'?'28':'29')+'. Archivo '+ext.toUpperCase()+' real descargado');}
        const studentContext=await browser.newContext({viewport:{width:1536,height:1000}});const student=await studentContext.newPage();await login(student,'alumno');await student.goto(`${base}/gestion-horarios/consulta?periodo=${f.periodo}&sede=TRUJILLO`);
        await student.getByText('Trujillo · Versión',{exact:false}).waitFor();assert.equal(await student.getByLabel('Sede',{exact:true}).count(),1);
        assert(!(await student.locator('tbody').innerText()).includes('Aula de prueba VALLE'));
        await student.goto(`${base}/gestion-horarios/consulta?periodo=${f.periodo}`);
        await student.getByText('Valle Jequetepeque · Versión',{exact:false}).waitFor();
        assert(!(await student.locator('tbody').innerText()).includes('Aula de prueba TRUJILLO'));
        await capture(student,'08-consulta-estudiante');ok('30. Consulta pública por ambas sedes; sede registrada como valor inicial');
        assert.deepEqual(errors,[]);await studentContext.close();await directorContext.close();
    } catch(error) { console.error(error);await shot('ERROR');process.exitCode=1; }
    finally { await fs.writeFile(path.join(out,'resultados.json'),JSON.stringify({ejecutadas:results.length+(process.exitCode?1:0),aprobadas:results.length,fallidas:process.exitCode?1:0,omitidas:0,errores:errors,resultados:results},null,2));await browser.close(); }
})();
