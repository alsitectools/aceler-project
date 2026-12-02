@php
    $assignedUser  = $milestone->milestone_assigned_to_user
        ? \App\Models\User::find($milestone->milestone_assigned_to_user)
        : null;
@endphp

<head>
    <link rel="stylesheet" href="{{ asset('assets/css/milestone.css') }}">
    <!--<script src="{{ asset('assets/js/milestone_uploadfiles.js') }}" defer></script>-->
</head>
<style>
    .ctr {
        display: flex;
        justify-content: center;
        align-items: center;
    }

    .modalMod {
        width: 50%;
    }

    #commonModal .dropdown-menu {
        max-height: 100px !important;
        overflow-y: auto !important;
    }
</style>
@if ($milestone && $currentWorkspace)
    <form id="asignMilestoneForm" method="post"
        onsubmit="document.querySelector('#saveAssignBtn').classList.add('disabled');"
        action="{{ route('projects.milestone.update', [$currentWorkspace->slug, $milestone->id]) }}"
        enctype="multipart/form-data">
        @csrf
        <div class="modal-body">
            <!-- Información general del hito -->

            <div class="row" style="display: none;">
                <div class="col-md-12">
                    <div class="form-group">
                        <input type="text" class="form-control form-control-light" id="milestone-title"
                            placeholder="{{ __('Enter Title') }}" value="{{ $milestone->title }}" name="title"
                            required disabled style="display: none;">

                        <input type="text" class="form-control form-control-light" id="milestone-secret-input"
                            placeholder="{{ __('Enter Title') }}" value="{{ $milestone->project_id }}" name="title"
                            required disabled style="display: none;" disabled>
                        <!-- Input hidden para mantener la prioridad actual -->
                        <input type="hidden" name="priority" value="{{ $milestone->priority }}">
                    </div>
                </div>
                <div class="row">
                    <div class="form-group col-md-6">
                        <input type="date" class="form-control form-control-light date" id="start_date"
                            name="start_date" value="{{ $milestone->project_id }}" disabled style="display: none;">
                    </div>
                    <div class="form-group col-md-6">
                        <input onclick="this.showPicker()" type="date" class="form-control form-control-light date"
                            id="end_date" name="end_date" value="{{ $milestone->end_date }}" required
                            style="display: none;">
                    </div>
                </div>
                <div class="form-group col-md-12">
                    <textarea class="form-control form-control-light" id="task-summary" rows="3" name="summary"
                        value="{{ $milestone->project_id }}" style="display: none;">{{ $milestone->summary }}</textarea>
                </div>
            </div>
            <!-- Apartado "Asignado a" -->
            <div class="row mt-3 ctr">
                <div id="requestBy-req" style="width: 37.5%">
                    <label class="col-form-label">{{ __('Assigned to') }}</label>
                    <input type="hidden" id="milestone-requested-by" value="{{ $milestone->assign_to }}">
                    <input type="text" class="form-control" id="search-requested-by"
                        placeholder="{{ __('Search') }}" name="search-requested-by" value="{{ $assignedUser->name ?? '' }}"
                        autocomplete="off">
                    <div id="user-select-req-by" aria-label="Default select example" class="dropdown-menu"
                        style="width: 45% !important;">
                        @foreach ($users as $u)
                            <div class="option list-group-item list-group-item-action stylelist ps-3"
                                collected-data-id="{{ $u->id }}" style="padding: 8px; cursor: pointer;">
                                {{ $u->name }}
                            </div>
                        @endforeach
                        <input type="text" name="req_assing_to" id="req_assing_To" style="display: none;"
                            value="{{ $milestone->milestone_assigned_to_user }}">
                    </div>
                    {{-- @dump($milestone) --}}


                </div>
                <!-- button to unassign the current user -->
                <div style="width:25%" id="unassign-user-btn-container">
                    <label class="col-form-label" style="font-size: 11px; opacity: 0;">Expected delivery date</label>
                    <button type="button" class="btn btn-danger" style="background-color: #AA182C; display: none;"
                        id="unassign-user-btn" onclick="unassignUser()">
                        {{ __('Unassign') }}
                    </button>
                </div>

                {{-- apartado fecha de entrega prevista --}}
                <div id="div-reqby-date" style="width: 37.5%">
                    <label class="col-form-label">{{ __('Expected delivery date') }}</label>
                    <input onclick="this.showPicker()" type="date" class="form-control form-control-light date"
                        id="planned_end_date" name="planned_end_date" value="{{ $milestone->planned_end_date }}">
                </div>
            </div>
            <!-- Archivos adjuntos existentes -->
            <div class="form-group col-md-12 mt-3" style="display: none;">
                <label for="file-uploadMilestone" class="form-label">
                    <strong>{{ __('Upload files') }}</strong>
                </label>
                <div>
                    <div class="col-md-12 dropzone browse-file" id="dropzonewidgetMilestone">
                        <div class="dz-message" data-dz-message>
                            <input type="file" id="file-uploadMilestone" style="display:none" multiple />
                            <span> {{ __('Drop files here to upload') }}</span>
                            <p class="text-muted" style="font-size:15px; margin:5px;">50MB</p>
                            <small class="text-muted">.png .gif .pdf .txt .doc .docx .zip .rar .dwg .dxf</small>
                        </div>
                    </div>
                    <div id="file-list"></div>
                    <p style="margin-top: 1%;">
                        <b>{{ __('Actual milestone files') }}</b>
                    </p>
                    <div class="actualMilestoneFiles">
                        @foreach ($milestone->files as $file)
                            @php
                                $extension = pathinfo($file->name, PATHINFO_EXTENSION);
                                $iconPath = file_exists(public_path('assets/iconFilesTypes/' . $extension . '.png'))
                                    ? 'assets/iconFilesTypes/' . $extension . '.png'
                                    : 'assets/iconFilesTypes/default.png';
                            @endphp
                            <div class="fileMilestoneEdit exist d-flex align-items-center mt-2"
                                data-file-id="{{ $file->id }}">
                                <img src="{{ asset($iconPath) }}" alt="{{ $extension }} icon"
                                    style="width: 20px; height: 25px;">
                                <div class="file-name ms-2">{{ $file->name }} <small
                                        class="text-muted">({{ $file->file_size }})</small></div>
                                <a class="buttonFiles"
                                    onclick="deleteFile({{ $milestone->project_id }}, '{{ $milestone->id }}', '{{ $file->name }}')">
                                    <i class="fa-solid fa-trash-alt" style="color:white"></i>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div id="hidden-file-inputs" style="display: flex;"></div>
            </div>
            <div id="hidden-file-inputs" style="display: flex;"></div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-light" id="closeBtn"
                data-bs-dismiss="modal">{{ __('Close') }}</button>
            @php
                $searchValue = $assignedUser->name ?? '';
                $dateValue = $milestone->planned_end_date ?? '';
                $shouldDisable = trim($searchValue) === '' || trim($dateValue) === '';
            @endphp
            <input type="submit" value="{{ __('Save Changes') }}"
                class="btn btn-primary{{ $shouldDisable ? ' disabled' : '' }}" id="saveAssignBtn"
                {{ $shouldDisable ? 'disabled' : '' }}>
        </div>
    </form>
@else
    <div class="container mt-5">
        <div class="card">
            <div class="card-body p-4">
                <h1>404</h1>
                <p>{{ __('Page Not Found') }}</p>
            </div>
        </div>
    </div>
@endif

<script>
    var assetBasePath = "{{ asset('assets/iconFilesTypes') }}/";
</script>

<script>
    var filesArray = [];

    function deleteFile(idProject, milestoneId, file) {
        const deleteUrl = '<?php echo url('/milestone/delete_file'); ?>';

        $.ajax({
            url: deleteUrl,
            method: 'POST',
            data: {
                "idProject": idProject,
                "milestoneId": milestoneId,
                "fileName": file,
                _token: $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                console.log("file succefully deleted")
            },
            error: function(xhr) {
                alert("An error occurred while downloading the file.");
                console.error(xhr.responseText);
            }
        });
    }

    document.getElementById('dropzonewidgetMilestone').addEventListener('click', function() {
        document.getElementById('file-uploadMilestone').click();
    });

    document.getElementById('file-uploadMilestone').addEventListener('change', function(event) {
        const newFiles = Array.from(event.target.files);
        const existingFileNames = Array.from(document.querySelectorAll('.file-name'))
            .map(fileNameElement => fileNameElement.textContent.trim().split(" (")[0]);

        newFiles.forEach(file => {
            let fileName = file.name;
            let fileBaseName = fileName.substring(0, fileName.lastIndexOf(".")) || fileName;
            let fileExtension = fileName.substring(fileName.lastIndexOf(".")) || "";
            let newFileName = fileName;

            while (existingFileNames.includes(newFileName)) {
                fileBaseName = fileBaseName.endsWith("_update") ? fileBaseName + "_update" :
                    fileBaseName + "_update";
                newFileName = `${fileBaseName}${fileExtension}`;
            }

            let renamedFile = new File([file], newFileName, {
                type: file.type,
                lastModified: file.lastModified
            });

            let fileKey = `${renamedFile.name}-${renamedFile.size}-${renamedFile.lastModified}`;
            if (!filesArray.some(f => `${f.name}-${f.size}-${f.lastModified}` === fileKey)) {
                filesArray.push(renamedFile);
                existingFileNames.push(newFileName);
            }
        });

        updateFileList();
    });

    function updateFileList() {
        const fileListElement = document.getElementById('file-list');
        const hiddenInputsContainer = document.getElementById('hidden-file-inputs');

        fileListElement.innerHTML = '';
        hiddenInputsContainer.innerHTML = '';

        filesArray.forEach(file => {
            const fileKey = `${file.name}-${file.size}-${file.lastModified}`;

            const fileContainer = document.createElement('div');
            fileContainer.classList.add('file', 'd-flex', 'align-items-center', 'mt-2');

            const icon = document.createElement('img');
            icon.src = getIconPath(file.name);
            icon.alt = `${getExtension(file.name)} icon`;
            icon.style.width = '20px';
            icon.style.height = '25px';
            fileContainer.appendChild(icon);

            const fileNameContainer = document.createElement('div');
            fileNameContainer.classList.add('file-name', 'ms-2');
            fileNameContainer.textContent = file.name;
            fileContainer.appendChild(fileNameContainer);

            const removeButton = document.createElement('a');
            removeButton.classList.add('buttonFiles');
            removeButton.innerHTML = '<i class="fa-solid fa-trash" style="color:white"></i>';
            removeButton.addEventListener('click', function() {
                filesArray = filesArray.filter(f => `${f.name}-${f.size}-${f.lastModified}` !==
                    fileKey);
                document.getElementById(fileKey).remove();
                updateFileList();
            });
            fileContainer.appendChild(removeButton);

            fileListElement.appendChild(fileContainer);

            if (!document.getElementById(fileKey)) {
                const input = document.createElement('input');
                input.type = 'file';
                input.name = 'new_files[]';
                input.id = fileKey;
                input.style.display = 'none';

                const dataTransfer = new DataTransfer();
                dataTransfer.items.add(file);
                input.files = dataTransfer.files;

                hiddenInputsContainer.appendChild(input);
            }
        });
    }

    function getIconPath(filename) {
        const extension = getExtension(filename);
        const supportedExtensions = ['pdf', 'doc', 'jpg', 'png', 'xlsx', 'txt', 'dwg', 'dxf', 'img', 'docx', 'zip'];
        return supportedExtensions.includes(extension) ?
            `${assetBasePath}${extension}.png` :
            `${assetBasePath}default.png`;
    }

    function getExtension(filename) {
        return filename.split('.').pop().toLowerCase();
    }

    function formatFileSize(bytes) {
        if (bytes < 1024) return `${bytes} B`;
        if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(2)} KB`;
        return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
    }



    // document.addEventListener("DOMContentLoaded", function() {
    //     const saveBtn = document.getElementById("saveAssignBtn");
    //     if (saveBtn) {
    //         saveBtn.addEventListener("click", function() {
    //             saveBtn.style.display = "none";
    //             saveBtn.form.submit();
    //         });
    //     }
    // });
</script>

<script>
    // Variables para el apartado "Asignado a"
    var searchInputReq = document.getElementById('search-requested-by');
    var optionsListReq = document.getElementById('user-select-req-by');
    var optionsReq = optionsListReq.getElementsByClassName('option');
    var hiddenInputReq = document.getElementById('req_assing_To');

    // Muestra el menú al hacer clic en el input
    searchInputReq.addEventListener('click', function(event) {
        event.stopPropagation();
        optionsListReq.style.display = 'block';
    });

    // Filtra las opciones conforme se escribe
    searchInputReq.addEventListener('input', function() {
        const filter = searchInputReq.value.toLowerCase();
        let hasVisibleOption = false;
        for (let i = 0; i < optionsReq.length; i++) {
            const option = optionsReq[i];
            const text = option.innerText.toLowerCase();
            if (text.includes(filter)) {
                option.style.display = 'block';
                hasVisibleOption = true;
            } else {
                option.style.display = 'none';
            }
        }
        optionsListReq.style.display = hasVisibleOption ? 'block' : 'none';
    });

    // Asigna el valor seleccionado y oculta el menú
    for (let i = 0; i < optionsReq.length; i++) {
        optionsReq[i].addEventListener('click', function() {
            const selectedUserId = this.getAttribute('collected-data-id');
            searchInputReq.value = this.innerText;
            hiddenInputReq.value = selectedUserId;
            optionsListReq.style.display = 'none';

        });
    }


    // Cierra el menú si se hace clic fuera del contenedor
    document.addEventListener('click', function(event) {
        if (!event.target.closest('#requestBy-req') && !event.target.closest('#search-requested-by')) {
            optionsListReq.style.display = 'none';
        }
    });

    var forceSaveEnabled = false;

    function unassignUser() {
        document.getElementById('search-requested-by').value = '';
        document.getElementById('req_assing_To').value = '';
        document.getElementById('planned_end_date').value = '';
        // Activar el botón de guardar aunque los campos estén vacíos
        forceSaveEnabled = true;
        var saveBtn = document.getElementById('saveAssignBtn');
        if (saveBtn) {
            saveBtn.disabled = false;
            saveBtn.classList.remove('disabled');
        }
    }
</script>
<script>
    const milestoneId = {{ $milestone->id }};

    async function displayNotification() {
        console.log('Generando notificacion de encargo creado');
        let milestoneTitle = document.getElementById('milestone-title').value;
        let milestoneParent;
        let milestoneRequestedBy;
        // Asignado elegido. Si el buscador está vacío no hay asignado aunque el campo oculto conserve
        // el anterior (el otro submit lo limpia, pero se ejecuta después de este).
        const assignSearch = document.getElementById('search-requested-by');
        let milestoneAssignedTo = (assignSearch && assignSearch.value.trim() === '')
            ? ''
            : String(document.getElementById('req_assing_To').value || '').trim();
        // Sin asignado (p. ej. «Desasignar»): no se avisa a nadie. Antes se convertía en -2 y el
        // servidor mandaba «Te han asignado un encargo» a todos los miembros del espacio de trabajo.
        if (milestoneAssignedTo === '' || milestoneAssignedTo === '-2') {
            return;
        }
        try {
            milestoneParent = document.getElementById('searchProject').value;
            console.log("Milestone parent:", milestoneParent);
            milestoneRequestedBy = document.getElementById('milestone-requested-by').value;
            console.log("Milestone requested by:", milestoneRequestedBy);
        } catch (error) {
            // No redeclaramos la variable, solo la asignamos
            milestoneParent = document.getElementById('milestone-secret-input').value;
            console.log("Milestone parent pero en el catch:", milestoneParent);
            milestoneRequestedBy = document.getElementById('milestone-requested-by').value;
            console.log("Milestone requested by:", milestoneRequestedBy);

            // Genera la URL con un placeholder y reemplázalo con el id obtenido
            const projectNameUrl = "{{ route('projects.milestone.getNameByID', ['id' => 'ID_PLACEHOLDER']) }}";
            const url = projectNameUrl.replace('ID_PLACEHOLDER', milestoneParent);

            try {
                const response = await fetch(url);
                const projectName = await response.text();
                console.log("Nombre del proyecto:", projectName);
                var plannedDate = document.getElementById('planned_end_date').value;
                // Format the date from YYYY-MM-DD to DD-MM-YYYY
                plannedDate = plannedDate.split('-').reverse().join('-');
                milestoneParent = projectName;
            } catch (err) {
                console.error("Error al obtener el nombre del proyecto:", err);
            }
        }

        // Aquí ya se tiene el valor correcto en milestoneParent y plannedDate formateado
        let msg = milestoneTitle + ' en ' + milestoneParent + '. La fecha de entrega prevista es ' + plannedDate;
        let ntipe = 4; // aquí siempre hay un asignado concreto
        if (!msg) return;
        try {
            const response = await fetch("{{ route('notifications.add') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": "{{ csrf_token() }}"
                },
                body: JSON.stringify({
                    workspace_id: {{ $currentWorkspace->id }},
                    msg: msg,
                    ntipe: ntipe,
                    milestoneAssignedTo: milestoneAssignedTo,
                    milestoneRequestedBy: milestoneRequestedBy,
                    milestone_id: milestoneId,
                })
            });
            const data = await response.json();
            if (data.success) {
                let notificationList = document.querySelector('.limited');
                let newNotification = document.createElement('div');
                newNotification.classList.add('notificationSTL');
                const spanMsg = document.createElement('span');
                spanMsg.className = 'textRepo';
                spanMsg.textContent = data.data.msg;
                const spanType = document.createElement('span');
                spanType.className = 'textRepo';
                spanType.textContent = data.data.type;
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn-close repoIcon';
                btn.setAttribute('aria-label', 'Close');
                newNotification.appendChild(spanMsg);
                newNotification.appendChild(spanType);
                newNotification.appendChild(btn);
                notificationList.prepend(newNotification);
            }
        } catch (error) {
            console.error("Error al agregar notificación:", error);
        }
    }

    document.getElementById('asignMilestoneForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    var formData = new FormData(this);
    var fromStatusChange = this.hasAttribute('data-from-status-change');

    try {
        await displayNotification();

        await $.ajax({
            url: this.action,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
        });

        // ✅ Guardado correcto: marcarlo para que el board NO revierta el drag
        // (el handler de hidden.bs.modal de milestoneboard compara assign-saved
        // para distinguir "cancelado" de "guardado"; si no se marca, siempre
        // dispara el revert y entra en carrera con el cambio de status a 2).
        $('#commonModal').data('assign-saved', true);

        // ✅ Si NO viene de drag&drop, recarga normal
        if (!fromStatusChange) {
            window.location.reload();
            return;
        }

        // ✅ Si viene de drag&drop (1->2), cerrar y al terminar cerrar, disparar evento
        const modalEl = document.getElementById('commonModal');

        // IMPORTANT: se dispara SOLO cuando se ha cerrado del todo
        $(modalEl).one('hidden.bs.modal', function() {
            document.dispatchEvent(new CustomEvent('milestoneAssigned', {
                detail: {
                    success: true,
                    milestoneId: {{ $milestone->id }},
                    projectId: {{ $milestone->project_id }},
                    wsSlug: "{{ $currentWorkspace->slug }}",
                    milestoneTitle: "{{ addslashes($milestone->title) }}"
                }
            }));
        });

        $('#commonModal').modal('hide');

    } catch (error) {
        console.error('Error:', error);
    }
});


    // Modificamos el comportamiento del botón cerrar
    document.getElementById('closeBtn').addEventListener('click', function() {
    const form = document.getElementById('asignMilestoneForm');
    const fromStatusChange = form && form.hasAttribute('data-from-status-change');

    // Cerrar modal
    $('#commonModal').modal('hide');

    // ✅ Al cerrar, recargar si NO es flujo 1->2
    // (si quieres recargar siempre, quita el if y deja solo location.reload())
    if (!fromStatusChange) {
        $(document.getElementById('commonModal')).one('hidden.bs.modal', function() {
            location.reload();
        });
    } else {
        // ✅ Si viene de drag&drop, recargar también (para “deshacer” el estado visual)
        $(document.getElementById('commonModal')).one('hidden.bs.modal', function() {
            location.reload();
        });
    }
});


    document.getElementById('asignMilestoneForm').addEventListener('submit', function() {
        const searchInput = document.getElementById('search-requested-by');
        const hiddenInput = document.getElementById('req_assing_To');

        // If the search input is empty, set the hidden input to an empty string
        if (searchInput.value.trim() === '') {
            hiddenInput.value = '';
        }
    });
</script>

<script>
    const observer = new MutationObserver(() => {
        const form = document.getElementById(
            "asignMilestoneForm");
        if (form) {
            const grandParent = form.parentElement?.parentElement;
            const greatGrandParent = grandParent?.parentElement;
            if (grandParent) {
                grandParent.classList.add("modalMod");
                greatGrandParent.classList.add("ctr");

                // Log the value of 'search-requested-by' when the popup opens
                var emptyOrNot = document.getElementById('search-requested-by').value;
                if (emptyOrNot === '') {
                    document.getElementById('unassign-user-btn').style.display = 'none';
                    document.getElementById('unassign-user-btn-container').style.display = 'none';
                    document.getElementById('div-reqby-date').style.width = '50%'
                    document.getElementById('requestBy-req').style.width = '50%';
                } else {
                    document.getElementById('unassign-user-btn').style.display = 'flex';
                    // if (document.documentElement.lang === 'es') {
                    //     document.getElementById('unassign-user-btn-container').style.marginBottom = '12px';
                    // }

                    document.getElementById('div-reqby-date').style.width = '37.5%'
                    document.getElementById('requestBy-req').style.width = '37.5%';
                }

                // Hide all close buttons
                const closeBtnCollection = document.getElementsByClassName('btn-close').length;
                for (let index = 0; index < closeBtnCollection; index++) {
                    document.getElementsByClassName('btn-close')[index].style.display = 'none';
                }
            }
        }
    });

    // Observamos todo el body en busca de cambios en el DOM
    observer.observe(document.body, {
        childList: true,
        subtree: true
    });
</script>
<script>
    // Validación para habilitar/deshabilitar el botón de guardar
    function validateSaveButton() {
        var searchInput = document.getElementById('search-requested-by');
        var dateInput = document.getElementById('planned_end_date');
        var saveBtn = document.getElementById('saveAssignBtn');
        if (!searchInput || !dateInput || !saveBtn) return;
        if (forceSaveEnabled) {
            saveBtn.disabled = false;
            saveBtn.classList.remove('disabled');
            return;
        }
        var searchFilled = searchInput.value.trim() !== '';
        var dateFilled = dateInput.value.trim() !== '';
        // Validar que el valor del input coincide con una opción
        var validUser = false;
        var options = document.getElementsByClassName('option');
        var inputValue = searchInput.value.trim().toLowerCase();
        for (var i = 0; i < options.length; i++) {
            if (options[i].innerText.trim().toLowerCase() === inputValue) {
                validUser = true;
                break;
            }
        }
        if (searchFilled && dateFilled && validUser) {
            saveBtn.disabled = false;
            saveBtn.classList.remove('disabled');
        } else {
            saveBtn.disabled = true;
            saveBtn.classList.add('disabled');
        }
    }

    document.getElementById('search-requested-by').addEventListener('input', validateSaveButton);
    document.getElementById('planned_end_date').addEventListener('input', function(e) {
        forceSaveEnabled = false;
        validateSaveButton();
    });
    document.getElementById('planned_end_date').addEventListener('change', function(e) {
        forceSaveEnabled = false;
        validateSaveButton();
    });
    document.getElementById('search-requested-by').addEventListener('input', function(e) {
        forceSaveEnabled = false;
        validateSaveButton();
    });

    // Si selecciona usuario del dropdown
    Array.from(document.getElementsByClassName('option')).forEach(function(option) {
        option.addEventListener('click', function() {
            setTimeout(validateSaveButton, 0);
        });
    });

    // Si pulsa desasignar usuario
    document.getElementById('unassign-user-btn').addEventListener('click', function() {
        setTimeout(validateSaveButton, 0);
    });

    // Validar al cargar la página (asegura el estado inicial)
    window.onload = validateSaveButton;
</script>
