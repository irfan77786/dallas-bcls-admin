@extends('layouts.main')
@section('title', 'City Fares')
@section('content')
<style>
    .btn i, .btn {
        margin-right: 5px !important;
    }
    .badge {
        margin-right: 5px !important;
    }
    #groupVehicleSelect{
        margin-right: 5px !important;
    }
    .btn {
        padding: 7px 14px;
        height: 36px;
        font-size: 13px;
        font-weight: 600;
        -moz-transition: 0.3s ease-in-out;
        -o-transition: 0.3s ease-in-out;
        -webkit-transition: 0.3s ease-in-out;
        transition: 0.3s ease-in-out;
    }
</style>
<style>
        .input-group-text {
            line-height: 1.5 !important;
        }
        .btn i {
            margin-right: 0px !important;
        }

        @media (max-width: 767px) {
            .mobileLocations {
                margin-bottom: 0px !important;
            }
            .internalCard {
                padding: 10px !important;
            }
            .badge {
                margin-bottom: 5px !important;
            }
            .mobileFareSection {
                padding: 0px !important;
            }
            .addcity {
                margin-top: 10px !important;
            }
        }
        /* Desktop */
        @media (min-width: 992px) {
            .mt-sm-2 {
                margin-bottom: 0px !important;
            }
            .addcity {
                margin-top: 0px !important;
            }
        }

    </style>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between p-3">
                    <h4 class="mb-0 text-primary">Create/Edit City Fare Group</h4>
                </div>
                <div class="card-body p-md-4">
                    <script>
                        window.vehicleNames = {
@foreach($vehicles as $v)
    '{{ $v->id }}': @json($v->vehicle_name),
@endforeach
                        };
                    </script>
                    <div class="row g-3 mb-3 mobileLocations">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Group Name</label>
                            <input type="text" class="form-control" id="groupName" placeholder="Enter group name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold addcity">Add City (USA)</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="groupCityInput" placeholder="Start typing a city">
                                <button class="btn btn-outline-primary ms-3 ml-2" type="button" id="addCityBtn">Add City</button>
                            </div>
                            <input type="hidden" id="groupCityPlaceId">
                        </div>
                    </div>
                    <div id="groupCityList" class="d-flex flex-wrap gap-2 mb-3"></div>

                    <div class="row g-3 align-items-end mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Add Vehicle</label>
                            <div class="input-group">
                                <select class="form-select" id="groupVehicleSelect">
                                    @foreach($vehicles as $v)
                                        <option value="{{ $v->id }}">{{ $v->vehicle_name }}</option>
                                    @endforeach
                                </select>
                                <button class="btn btn-outline-primary ms-3" type="button" id="addVehicleBtn">Add Vehicle</button>
                            </div>
                        </div>
                    </div>

                    <div id="groupVehicleEditors" class="mt-3"></div>

                    <div class="mt-4 pt-3 border-top d-flex gap-2">
                        <button id="saveGroupBtn" class="btn btn-success btn-lg shadow-sm" type="button"><i class="fas fa-save me-2"></i> Save Group</button>
                        <button id="resetGroupBtn" class="btn btn-outline-secondary btn-lg shadow-sm ms-3" type="button">Reset</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between p-3">
                    <h4 class="mb-0 text-primary">City Fare Groups</h4>
                </div>
                <div class="card-body p-4">
                    <div id="groupList" class="list-group"></div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('script')
<script src="{{ asset('plugins/sweetalert/dist/sweetalert.min.js') }}"></script>
<script src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google_maps.api_key') }}&libraries=places&loading=async&callback=initAutocomplete" async defer></script>
<script>
  // Global callback for Google Maps
  function initAutocomplete() {
      // Logic handled inside DOMContentLoaded via initMapLogic
      if (window.initMapLogic) window.initMapLogic();
  }

  document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    const groupNameInput = document.getElementById('groupName');
    const groupCityInput = document.getElementById('groupCityInput');
    const groupCityPlaceIdInput = document.getElementById('groupCityPlaceId');
    const addCityBtn = document.getElementById('addCityBtn');
    const groupCityList = document.getElementById('groupCityList');
    const groupVehicleSelect = document.getElementById('groupVehicleSelect');
    const addVehicleBtn = document.getElementById('addVehicleBtn');
    const groupVehicleEditors = document.getElementById('groupVehicleEditors');
    const saveGroupBtn = document.getElementById('saveGroupBtn');
    const resetGroupBtn = document.getElementById('resetGroupBtn');
    const groupList = document.getElementById('groupList');
    let groupEditingId = null;
    let groupCities = [];
    const groupVehicleMap = new Map();

    function makeDistanceRow({ type = 'Next', miles = 1, rate = 0, isRemaining = false, _id = null } = {}) {
      const row = document.createElement('div');
      row.className = 'row g-2 align-items-center mb-2 rate-row bg-white p-2 border rounded shadow-sm';
      if (_id) row.dataset.id = _id;
      const badgeClass = type === 'First' ? 'bg-primary' : 'bg-secondary';
      const milesValue = isRemaining ? 'remaining' : miles;
      
      row.innerHTML = `
        <div class="col-12 col-md-auto text-start text-md-center">
             <span class="badge ${badgeClass} text-white p-2" style="min-width: 60px;">${type}</span>
        </div>
        <div class="col-12 col-md">
            <div class="input-group">
                ${isRemaining ? 
                    `<input type="text" class="form-control text-center" value="${milesValue}" disabled>` : 
                    `<input type="number" class="form-control text-center" value="${milesValue}" min="0" step="1">`
                }
                <span class="input-group-text">miles</span>
            </div>
        </div>
        <div class="col-auto d-none d-md-block text-muted fw-bold">@</div>
        <div class="col-12 col-md">
            <div class="input-group">
                <span class="input-group-text">$</span>
                <input type="number" class="form-control text-end" step="0.01" value="${rate}">
                <span class="input-group-text">/mi</span>
            </div>
        </div>
        <div class="col-12 col-md-auto text-end">
             <button type="button" class="btn btn-outline-danger remove-row w-100"><i class="fas fa-trash-alt"></i></button>
        </div>
      `;
      return row;
    }

    function makeStopRow({ type = 'Next', mins = 1, rate = 0, isRemaining = false, _id = null } = {}) {
      const row = document.createElement('div');
      row.className = 'row g-2 align-items-center mb-2 rate-row bg-white p-2 border rounded shadow-sm';
      if (_id) row.dataset.id = _id;
      const badgeClass = type === 'First' ? 'bg-primary' : 'bg-secondary';
      const minsValue = isRemaining ? 'remaining' : mins;
      
      row.innerHTML = `
        <div class="col-12 col-md-auto text-start text-md-center">
             <span class="badge ${badgeClass} text-white p-2" style="min-width: 60px;">${type}</span>
        </div>
        <div class="col-12 col-md">
            <div class="input-group">
                ${isRemaining ? 
                    `<input type="text" class="form-control text-center" value="${minsValue}" disabled>` : 
                    `<input type="number" class="form-control text-center" value="${minsValue}" min="0" step="1">`
                }
                <span class="input-group-text">min</span>
            </div>
        </div>
        <div class="col-auto d-none d-md-block text-muted fw-bold">@</div>
        <div class="col-12 col-md">
            <div class="input-group">
                <span class="input-group-text">$</span>
                <input type="number" class="form-control text-end" step="0.01" value="${rate}">
                <span class="input-group-text">/min</span>
            </div>
        </div>
        <div class="col-12 col-md-auto text-end">
             <button type="button" class="btn btn-outline-danger remove-row w-100"><i class="fas fa-trash-alt"></i></button>
        </div>
      `;
      return row;
    }

    function hexId() {
        const chars = 'abcdef0123456789';
        let s = '';
        for (let i = 0; i < 24; i++) s += chars[Math.floor(Math.random() * chars.length)];
        return s;
    }

    function makePill(label, onRemove) {
        const pill = document.createElement('span');
        pill.className = 'badge bg-primary text-white d-inline-flex align-items-center me-2 mb-2 p-2';
        pill.style.fontSize = '14px';
        pill.innerHTML = `
            <span>${label}</span>
            <i class="fas fa-times" style="margin-left: 10px; cursor: pointer;"></i>
        `;
        pill.querySelector('i').addEventListener('click', (e) => {
            e.stopPropagation();
            onRemove();
        });
        return pill;
    }

    function makeVehicleEditor(vehicleId, vehicleName, preset) {
        const container = document.createElement('div');
        container.className = 'card shadow-sm mb-4 border-light';
        container.dataset.vehicleId = String(vehicleId);
        container.innerHTML = `
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <h5 class="mb-0 text-dark fw-bold">${vehicleName}</h5>
                <button type="button" class="btn btn-sm btn-outline-danger remove-vehicle"><i class="fas fa-trash-alt me-1"></i> Remove Vehicle</button>
            </div>
            <div class="card-body">
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Base Rate ($)</label>
                        <input type="number" class="form-control form-control-lg base-rate" step="0.01" value="${preset?.base_rate ?? 0}" placeholder="0.00">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Gratuity (%)</label>
                        <input type="number" class="form-control form-control-lg gratuity-rate" step="0.01" value="${preset?.gratuity ?? 0}" placeholder="0">
                    </div>
                </div>
                <div class="row g-4">
                    <div class="col-lg-7 mobileFareSection">
                        <div class="card h-100 shadow-sm border-0 bg-light">
                            <div class="card-body internalCard">
                                <h6 class="text-primary mb-4"><i class="fas fa-road me-2"></i>Distance Rate Configuration</h6>
                                <div class="mb-4 distance-list"></div>
                                <button class="btn btn-outline-primary w-100 add-distance" type="button"><i class="fas fa-plus me-1"></i> Add Distance Tier</button>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-5 mobileFareSection">
                        <div class="card h-100 shadow-sm border-0 bg-light">
                            <div class="card-body internalCard">
                                <h6 class="text-primary mb-4"><i class="fas fa-clock me-2"></i>Stop Rate Configuration</h6>
                                <div class="mb-4 stop-list"></div>
                                <button class="btn btn-outline-primary w-100 add-stop" type="button"><i class="fas fa-plus me-1"></i> Add Stop Tier</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        const distanceList = container.querySelector('.distance-list');
        const stopList = container.querySelector('.stop-list');
        const addDistanceBtn = container.querySelector('.add-distance');
        const addStopBtn = container.querySelector('.add-stop');
        const initialDistance = preset?.distance_rates || [];
        const initialStop = preset?.waiting_time_rates || [];
        if (!initialDistance.length) {
            distanceList.appendChild(makeDistanceRow({ type: 'First', miles: 1, rate: 80 }));
            distanceList.appendChild(makeDistanceRow({ type: 'Next', miles: 14, rate: 0 }));
            distanceList.appendChild(makeDistanceRow({ type: 'Next', miles: 'remaining', rate: 2.5, isRemaining: true }));
        } else {
            initialDistance.forEach((item, idx) => {
                const isRem = String(item.distance) === 'remaining';
                const miles = isRem ? 'remaining' : item.distance;
                const type = idx === 0 ? 'First' : 'Next';
                distanceList.appendChild(makeDistanceRow({ type, miles, rate: item.rate, isRemaining: isRem, _id: item._id }));
            });
            const last = initialDistance[initialDistance.length - 1];
            if (!last || String(last.distance) !== 'remaining') {
                distanceList.appendChild(makeDistanceRow({ type: 'Next', miles: 'remaining', rate: 0, isRemaining: true }));
            }
        }
        if (!initialStop.length) {
            stopList.appendChild(makeStopRow({ type: 'First', mins: 1, rate: 20 }));
            stopList.appendChild(makeStopRow({ type: 'Next', mins: 14, rate: 0 }));
            stopList.appendChild(makeStopRow({ type: 'Next', mins: 'remaining', rate: 1, isRemaining: true }));
        } else {
            initialStop.forEach((item, idx) => {
                const isRem = String(item.time) === 'remaining';
                const mins = isRem ? 'remaining' : item.time;
                const type = idx === 0 ? 'First' : 'Next';
                stopList.appendChild(makeStopRow({ type, mins, rate: item.rate, isRemaining: isRem, _id: item._id }));
            });
            const last = initialStop[initialStop.length - 1];
            if (!last || String(last.time) !== 'remaining') {
                stopList.appendChild(makeStopRow({ type: 'Next', mins: 'remaining', rate: 0, isRemaining: true }));
            }
        }
        addDistanceBtn.addEventListener('click', () => {
            const rows = Array.from(distanceList.querySelectorAll('.rate-row'));
            const remainingRow = rows.find(r => {
                const i = r.querySelector('input');
                return i && (i.disabled || i.value === 'remaining');
            });
            const newTier = makeDistanceRow({ miles: 1, rate: 10 });
            if (remainingRow) {
                distanceList.insertBefore(newTier, remainingRow);
                distanceList.appendChild(remainingRow);
            } else {
                distanceList.appendChild(newTier);
                distanceList.appendChild(makeDistanceRow({ type: 'Next', miles: 'remaining', rate: 2.2, isRemaining: true }));
            }
        });
        addStopBtn.addEventListener('click', () => {
            const rows = Array.from(stopList.querySelectorAll('.rate-row'));
            const remainingRow = rows.find(r => {
                const i = r.querySelector('input');
                return i && (i.disabled || i.value === 'remaining');
            });
            const newTier = makeStopRow({ mins: 1, rate: 1 });
            if (remainingRow) {
                stopList.insertBefore(newTier, remainingRow);
                stopList.appendChild(remainingRow);
            } else {
                stopList.appendChild(newTier);
                stopList.appendChild(makeStopRow({ type: 'Next', mins: 'remaining', rate: 1, isRemaining: true }));
            }
        });
        container.querySelector('.remove-vehicle').addEventListener('click', () => {
            groupVehicleMap.delete(String(vehicleId));
            container.remove();
        });
        groupVehicleEditors.appendChild(container);
        groupVehicleMap.set(String(vehicleId), container);
    }

    function collectVehicleEditor(container) {
        const baseRate = parseFloat(container.querySelector('.base-rate').value || '0');
        const gratuity = parseFloat(container.querySelector('.gratuity-rate').value || '0');
        const distanceRows = container.querySelectorAll('.distance-list .rate-row');
        const stopRows = container.querySelectorAll('.stop-list .rate-row');
        const distance_rates = [];
        distanceRows.forEach((row) => {
            const inputs = row.querySelectorAll('input');
            const milesVal = inputs[0].value;
            const rateVal = parseFloat(inputs[1].value || '0');
            if (!row.querySelector('input[disabled]')) {
                distance_rates.push({ distance: String(milesVal), rate: rateVal });
            } else {
                distance_rates.push({ distance: 'remaining', rate: rateVal });
            }
        });
        const waiting_time_rates = [];
        stopRows.forEach((row) => {
            const inputs = row.querySelectorAll('input');
            const minsVal = inputs[0].value;
            const rateVal = parseFloat(inputs[1].value || '0');
            if (!row.querySelector('input[disabled]')) {
                waiting_time_rates.push({ time: String(minsVal), rate: rateVal });
            } else {
                waiting_time_rates.push({ time: 'remaining', rate: rateVal });
            }
        });
        return { base_rate: baseRate, gratuity, distance_rates, waiting_time_rates };
    }

    addCityBtn.addEventListener('click', () => {
        const pid = groupCityPlaceIdInput.value;
        const name = groupCityInput.value.trim();
        if (!pid || !name) return;
        const exists = groupCities.find(c => c.place_id === pid);
        if (exists) return;
        const item = { place_id: pid, name };
        groupCities.push(item);
        const pill = makePill(name, () => {
            groupCities = groupCities.filter(c => c.place_id !== pid);
            pill.remove();
        });
        groupCityList.appendChild(pill);
        groupCityInput.value = '';
        groupCityPlaceIdInput.value = '';
    });

    addVehicleBtn.addEventListener('click', () => {
        const vid = groupVehicleSelect.value;
        const vname = groupVehicleSelect.options[groupVehicleSelect.selectedIndex].text;
        if (!vid || groupVehicleMap.has(String(vid))) return;
        makeVehicleEditor(vid, vname, null);
    });

    function resetGroupForm() {
        groupEditingId = null;
        groupNameInput.value = '';
        groupCities = [];
        groupCityList.innerHTML = '';
        groupVehicleEditors.innerHTML = '';
        groupVehicleMap.clear();
    }

    function saveGroup() {
        const name = groupNameInput.value.trim();
        if (!name) { swal('warning', 'Please Enter group name', 'warning'); return; }
        if (!groupCities.length) { alert('Add at least one city'); return; }
        const vehiclesPayload = [];
        groupVehicleMap.forEach((container, vid) => {
            const data = collectVehicleEditor(container);
            vehiclesPayload.push({ vehicle_id: Number(vid), ...data });
        });
        if (!vehiclesPayload.length) { alert('Add at least one vehicle'); return; }
        const payload = { name, cities: groupCities, vehicles: vehiclesPayload };
        const method = groupEditingId ? 'PUT' : 'POST';
        const url = groupEditingId ? `/rate-city-groups/${groupEditingId}` : `/rate-city-groups`;
        fetch(url, {
            method,
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify(payload),
        })
        .then(r => r.json())
        .then(() => {
            loadGroups();
            resetGroupForm();
            if (window.swal) {
                swal('Success', 'Group saved successfully', 'success');
            } else {
                alert('Group saved successfully');
            }
        })
        .catch(() => {
            if (window.swal) {
                swal('Error', 'Failed to save group', 'error');
            } else {
                alert('Failed to save group');
            }
        });
    }

    function loadGroups() {
        fetch('/rate-city-groups', { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(res => {
                const items = res.data || [];
                groupList.innerHTML = '';
                items.forEach(g => {
                    const li = document.createElement('div');
                    li.className = 'list-group-item';
                    const cityLabels = (g.cities || []).map(c => c.name).join(', ');
                    const vehicleLabels = (g.vehicles || []).map(v => `${v.vehicle_name}: $${v.base_rate} / ${v.gratuity}%`).join(' | ');
                    li.innerHTML = `
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fw-bold">${g.name}</div>
                                <div class="text-muted small">Cities: ${cityLabels || 'None'}</div>
                                <div class="text-muted small">Fares: ${vehicleLabels || 'None'}</div>
                            </div>
                            <div class="d-flex gap-2">
                                <button class="btn btn-sm btn-primary edit-group" data-id="${g.id}">Edit</button>
                                <button class="btn btn-sm btn-danger delete-group" data-id="${g.id}">Delete</button>
                            </div>
                        </div>
                    `;
                    groupList.appendChild(li);
                });
            });
    }

    function editGroup(id) {
        fetch(`/rate-city-groups/${id}`, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(g => {
                resetGroupForm();
                groupEditingId = g.id;
                groupNameInput.value = g.name || '';
                (g.cities || []).forEach(c => {
                    const pid = c.place_id;
                    const name = c.name;
                    groupCities.push({ place_id: pid, name });
                    const pill = makePill(name, () => {
                        groupCities = groupCities.filter(x => x.place_id !== pid);
                        pill.remove();
                    });
                    groupCityList.appendChild(pill);
                });
                (g.vehicles || []).forEach(v => {
                    const vid = String(v.vehicle_id);
                    const vname = (window.vehicleNames && window.vehicleNames[vid]) || `Vehicle ${vid}`;
                    makeVehicleEditor(vid, vname, v);
                });
            });
    }

    function deleteGroup(id) {
        fetch(`/rate-city-groups/${id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(() => {
            loadGroups();
            if (window.swal) {
                swal('Success', 'Group deleted successfully', 'success');
            } else {
                alert('Group deleted successfully');
            }
        });
    }

    saveGroupBtn.addEventListener('click', saveGroup);
    resetGroupBtn.addEventListener('click', resetGroupForm);

    groupList.addEventListener('click', (e) => {
        const editBtn = e.target.closest('.edit-group');
        if (editBtn) {
            editGroup(editBtn.dataset.id);
            return;
        }
        const delBtn = e.target.closest('.delete-group');
        if (delBtn) {
            deleteGroup(delBtn.dataset.id);
        }
    });

    loadGroups();

    document.addEventListener('click', (e) => {
      if (e.target.closest('.remove-row')) {
        const row = e.target.closest('.rate-row');
        if (row) row.remove();
      }
    });

    window.initMapLogic = function() {
        if (!window.google || !window.google.maps || !window.google.maps.places) return;
        
        // Bias results towards Texas/Dallas area
        const texasBounds = {
            north: 36.5,
            south: 25.8,
            east: -93.5,
            west: -106.6,
        };

        const options = {
            types: ['locality'],
            componentRestrictions: { country: 'us' },
            fields: ['place_id', 'name'],
            bounds: texasBounds,
            strictBounds: true // Restrict strictly to Texas region to avoid irrelevant cities
        };

        const ac2 = new google.maps.places.Autocomplete(groupCityInput, options);
        ac2.addListener('place_changed', () => {
            const place = ac2.getPlace();
            if (!place || !place.place_id) return;
            groupCityPlaceIdInput.value = place.place_id;
            groupCityInput.value = place.name || '';
        });
    };

    if (window.google && window.google.maps && window.google.maps.places) {
        window.initMapLogic();
    }
  });
</script>
@endpush
@endsection
