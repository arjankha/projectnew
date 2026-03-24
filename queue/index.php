<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';
?>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">Queue Management</h3>
        <h6 class="op-7 mb-2">Manage patient queues and waiting times</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <button class="btn btn-primary btn-round" data-bs-toggle="modal" data-bs-target="#addToQueueModal">
            <i class="fa fa-plus me-2"></i>Add to Queue
        </button>
    </div>
</div>

<!-- Queue Statistics -->
<div class="row">
    <div class="col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-warning bubble-shadow-small">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Waiting</p>
                            <h4 class="card-title">15</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-info bubble-shadow-small">
                            <i class="fas fa-user-clock"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">In Progress</p>
                            <h4 class="card-title">5</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-success bubble-shadow-small">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Completed</p>
                            <h4 class="card-title">42</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-secondary bubble-shadow-small">
                            <i class="fas fa-hourglass-half"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Avg Wait Time</p>
                            <h4 class="card-title">25m</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Current Queue -->
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Current Queue</h4>
                    <div class="ms-auto">
                        <select class="form-select" style="width: 200px;">
                            <option>All Departments</option>
                            <option>Emergency Room</option>
                            <option>Out-Patient</option>
                            <option>Laboratory</option>
                            <option>Radiology</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Queue #</th>
                                <th>Patient</th>
                                <th>Department</th>
                                <th>Priority</th>
                                <th>Check-in Time</th>
                                <th>Wait Time</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Q001</strong></td>
                                <td>John Doe<br><small class="text-muted">PAT001</small></td>
                                <td>Emergency Room</td>
                                <td><span class="badge badge-danger">High</span></td>
                                <td>08:30 AM</td>
                                <td>5 minutes</td>
                                <td><span class="badge badge-info">In Progress</span></td>
                                <td>
                                    <button class="btn btn-sm btn-success">
                                        <i class="fa fa-check"></i> Complete
                                    </button>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Q002</strong></td>
                                <td>Jane Smith<br><small class="text-muted">PAT002</small></td>
                                <td>Out-Patient</td>
                                <td><span class="badge badge-warning">Medium</span></td>
                                <td>08:45 AM</td>
                                <td>15 minutes</td>
                                <td><span class="badge badge-warning">Waiting</span></td>
                                <td>
                                    <button class="btn btn-sm btn-primary">
                                        <i class="fa fa-play"></i> Call Next
                                    </button>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Q003</strong></td>
                                <td>Robert Johnson<br><small class="text-muted">PAT003</small></td>
                                <td>Laboratory</td>
                                <td><span class="badge badge-success">Low</span></td>
                                <td>09:00 AM</td>
                                <td>25 minutes</td>
                                <td><span class="badge badge-warning">Waiting</span></td>
                                <td>
                                    <button class="btn btn-sm btn-primary">
                                        <i class="fa fa-play"></i> Call Next
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add to Queue Modal -->
<div class="modal fade" id="addToQueueModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Patient to Queue</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form>
                    <div class="form-group">
                        <label>Patient</label>
                        <select class="form-select" required>
                            <option value="">Select Patient</option>
                            <option value="PAT001">John Doe (PAT001)</option>
                            <option value="PAT002">Jane Smith (PAT002)</option>
                            <option value="PAT003">Robert Johnson (PAT003)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Department</label>
                        <select class="form-select" required>
                            <option value="">Select Department</option>
                            <option value="ER">Emergency Room</option>
                            <option value="OPD">Out-Patient</option>
                            <option value="LAB">Laboratory</option>
                            <option value="RAD">Radiology</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Priority</label>
                        <select class="form-select" required>
                            <option value="Low">Low</option>
                            <option value="Medium">Medium</option>
                            <option value="High">High</option>
                            <option value="Emergency">Emergency</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Notes</label>
                        <textarea class="form-control" rows="3" placeholder="Any special notes or instructions..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary">Add to Queue</button>
            </div>
        </div>
    </div>
</div>