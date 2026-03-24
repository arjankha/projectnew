<?php
/**
 * UI Components - DataTables
 */
$pageTitle = "DataTables";
require_once '../includes/initial.php';
?>

<div class="container">
    <div class="page-inner">
        <div class="page-header">
            <h3 class="fw-bold mb-3">DataTables</h3>
            <ul class="breadcrumbs mb-3">
                <li class="nav-home"><a href="../admin/dashboard.php"><i class="icon-home"></i></a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="index.php">Components</a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="#">Tables</a></li>
            </ul>
        </div>

        <!-- Basic Table -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Basic Bootstrap Table</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Department</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>1</td>
                                <td>John Doe</td>
                                <td>Cardiology</td>
                                <td><span class="badge bg-success">Active</span></td>
                            </tr>
                            <tr>
                                <td>2</td>
                                <td>Jane Smith</td>
                                <td>Neurology</td>
                                <td><span class="badge bg-warning">Pending</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <pre class="bg-light p-3 rounded"><code>&lt;table class="table table-bordered table-hover"&gt;
    &lt;thead&gt;
        &lt;tr&gt;
            &lt;th&gt;#&lt;/th&gt;
            &lt;th&gt;Name&lt;/th&gt;
        &lt;/tr&gt;
    &lt;/thead&gt;
    &lt;tbody&gt;
        &lt;tr&gt;
            &lt;td&gt;1&lt;/td&gt;
            &lt;td&gt;John&lt;/td&gt;
        &lt;/tr&gt;
    &lt;/tbody&gt;
&lt;/table&gt;</code></pre>
            </div>
        </div>

        <!-- Table Styles -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Table Style Variations</h4>
            </div>
            <div class="card-body">
                <h5>Striped Table</h5>
                <table class="table table-striped mb-4">
                    <thead><tr><th>Name</th><th>Role</th></tr></thead>
                    <tbody>
                        <tr><td>Alice</td><td>Doctor</td></tr>
                        <tr><td>Bob</td><td>Nurse</td></tr>
                        <tr><td>Charlie</td><td>Admin</td></tr>
                    </tbody>
                </table>
                
                <h5>Small/Compact Table</h5>
                <table class="table table-sm table-bordered mb-4">
                    <thead><tr><th>ID</th><th>Name</th><th>Status</th></tr></thead>
                    <tbody>
                        <tr><td>1</td><td>Item 1</td><td>Active</td></tr>
                        <tr><td>2</td><td>Item 2</td><td>Inactive</td></tr>
                    </tbody>
                </table>
                
                <h5>Dark Header</h5>
                <table class="table mb-4">
                    <thead class="table-dark">
                        <tr><th>Name</th><th>Department</th></tr>
                    </thead>
                    <tbody>
                        <tr><td>Alice</td><td>Cardiology</td></tr>
                        <tr><td>Bob</td><td>Neurology</td></tr>
                    </tbody>
                </table>
                
                <pre class="bg-light p-3 rounded"><code>&lt;table class="table table-striped"&gt;...&lt;/table&gt;
&lt;table class="table table-bordered"&gt;...&lt;/table&gt;
&lt;table class="table table-hover"&gt;...&lt;/table&gt;
&lt;table class="table table-sm"&gt;...&lt;/table&gt;
&lt;thead class="table-dark"&gt;...&lt;/thead&gt;</code></pre>
            </div>
        </div>

        <!-- DataTable Basic -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">DataTable - Basic</h4>
                <p class="text-muted mb-0">With search, pagination, and sorting</p>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="basic-datatables" class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Position</th>
                                <th>Office</th>
                                <th>Age</th>
                                <th>Start Date</th>
                                <th>Salary</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td>1</td><td>Tiger Nixon</td><td>System Architect</td><td>Edinburgh</td><td>61</td><td>2011/04/25</td><td>$320,800</td></tr>
                            <tr><td>2</td><td>Garrett Winters</td><td>Accountant</td><td>Tokyo</td><td>63</td><td>2011/07/25</td><td>$170,750</td></tr>
                            <tr><td>3</td><td>Ashton Cox</td><td>Junior Technical Author</td><td>San Francisco</td><td>66</td><td>2009/01/12</td><td>$86,000</td></tr>
                            <tr><td>4</td><td>Cedric Kelly</td><td>Senior Javascript Developer</td><td>Edinburgh</td><td>22</td><td>2012/03/29</td><td>$433,060</td></tr>
                            <tr><td>5</td><td>Airi Satou</td><td>Accountant</td><td>Tokyo</td><td>33</td><td>2008/11/28</td><td>$162,700</td></tr>
                            <tr><td>6</td><td>Brielle Williamson</td><td>Integration Specialist</td><td>New York</td><td>61</td><td>2012/12/02</td><td>$372,000</td></tr>
                            <tr><td>7</td><td>Herrod Chandler</td><td>Sales Assistant</td><td>San Francisco</td><td>59</td><td>2012/08/06</td><td>$137,500</td></tr>
                            <tr><td>8</td><td>Rhona Davidson</td><td>Integration Specialist</td><td>Tokyo</td><td>55</td><td>2010/10/14</td><td>$327,900</td></tr>
                            <tr><td>9</td><td>Colleen Hurst</td><td>Javascript Developer</td><td>San Francisco</td><td>39</td><td>2009/09/15</td><td>$205,500</td></tr>
                            <tr><td>10</td><td>Sonya Frost</td><td>Software Engineer</td><td>Edinburgh</td><td>23</td><td>2008/12/13</td><td>$103,600</td></tr>
                            <tr><td>11</td><td>Jena Gaines</td><td>Office Manager</td><td>London</td><td>30</td><td>2008/12/19</td><td>$90,560</td></tr>
                            <tr><td>12</td><td>Quinn Flynn</td><td>Support Lead</td><td>Edinburgh</td><td>22</td><td>2013/03/03</td><td>$342,000</td></tr>
                        </tbody>
                    </table>
                </div>
                <pre class="bg-light p-3 rounded mt-3"><code>// Basic DataTable
$('#basic-datatables').DataTable();</code></pre>
            </div>
        </div>

        <!-- DataTable with Buttons -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">DataTable - With Export Buttons</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="button-datatables" class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Position</th>
                                <th>Office</th>
                                <th>Age</th>
                                <th>Start Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td>Tiger Nixon</td><td>System Architect</td><td>Edinburgh</td><td>61</td><td>2011/04/25</td></tr>
                            <tr><td>Garrett Winters</td><td>Accountant</td><td>Tokyo</td><td>63</td><td>2011/07/25</td></tr>
                            <tr><td>Ashton Cox</td><td>Junior Technical Author</td><td>San Francisco</td><td>66</td><td>2009/01/12</td></tr>
                            <tr><td>Cedric Kelly</td><td>Senior Javascript Developer</td><td>Edinburgh</td><td>22</td><td>2012/03/29</td></tr>
                            <tr><td>Airi Satou</td><td>Accountant</td><td>Tokyo</td><td>33</td><td>2008/11/28</td></tr>
                        </tbody>
                    </table>
                </div>
                <pre class="bg-light p-3 rounded mt-3"><code>// DataTable with Export Buttons
$('#button-datatables').DataTable({
    dom: 'Bfrtip',
    buttons: ['copy', 'csv', 'excel', 'pdf', 'print']
});</code></pre>
            </div>
        </div>

        <!-- DataTable Custom Configuration -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">DataTable - Custom Configuration</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="custom-datatables" class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Department</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>1</td>
                                <td>Dr. John Smith</td>
                                <td>Cardiology</td>
                                <td><span class="badge bg-success">Active</span></td>
                                <td>
                                    <button class="btn btn-sm btn-info"><i class="fas fa-eye"></i></button>
                                    <button class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></button>
                                    <button class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>
                            <tr>
                                <td>2</td>
                                <td>Dr. Jane Doe</td>
                                <td>Neurology</td>
                                <td><span class="badge bg-warning">On Leave</span></td>
                                <td>
                                    <button class="btn btn-sm btn-info"><i class="fas fa-eye"></i></button>
                                    <button class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></button>
                                    <button class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>
                            <tr>
                                <td>3</td>
                                <td>Dr. Alice Brown</td>
                                <td>Pediatrics</td>
                                <td><span class="badge bg-danger">Inactive</span></td>
                                <td>
                                    <button class="btn btn-sm btn-info"><i class="fas fa-eye"></i></button>
                                    <button class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></button>
                                    <button class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <pre class="bg-light p-3 rounded mt-3"><code>// Custom DataTable
$('#custom-datatables').DataTable({
    pageLength: 10,
    lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]],
    order: [[0, 'asc']],
    columnDefs: [
        { orderable: false, targets: -1 } // Disable sorting on Actions column
    ],
    language: {
        search: "Filter:",
        lengthMenu: "Show _MENU_ entries",
        info: "Showing _START_ to _END_ of _TOTAL_ records"
    }
});</code></pre>
            </div>
        </div>

        <!-- AJAX DataTable Example -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">DataTable - AJAX Loading Pattern</h4>
            </div>
            <div class="card-body">
                <pre class="bg-light p-3 rounded"><code>// Server-side processing DataTable
$('#ajax-datatables').DataTable({
    processing: true,
    serverSide: true,
    ajax: {
        url: 'ajax/get_data.php',
        type: 'POST'
    },
    columns: [
        { data: 'id' },
        { data: 'name' },
        { data: 'department' },
        { 
            data: 'status',
            render: function(data) {
                var badgeClass = data == 'Active' ? 'bg-success' : 'bg-danger';
                return '&lt;span class="badge ' + badgeClass + '"&gt;' + data + '&lt;/span&gt;';
            }
        },
        {
            data: 'id',
            orderable: false,
            render: function(data) {
                return '&lt;button class="btn btn-sm btn-info" onclick="viewItem('+data+')"&gt;' +
                       '&lt;i class="fas fa-eye"&gt;&lt;/i&gt;&lt;/button&gt;';
            }
        }
    ]
});

// Reload table
$('#ajax-datatables').DataTable().ajax.reload();</code></pre>
            </div>
        </div>

        <!-- Common DataTable Patterns -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Common DataTable Patterns</h4>
            </div>
            <div class="card-body">
                <pre class="bg-light p-3 rounded"><code>// 1. Get selected row data
var table = $('#myTable').DataTable();
$('#myTable tbody').on('click', 'tr', function() {
    var data = table.row(this).data();
    console.log('Selected:', data);
});

// 2. Add row dynamically
table.row.add(['New', 'Row', 'Data']).draw();

// 3. Delete row
table.row('.selected').remove().draw();

// 4. Search specific column
table.column(2).search('searchTerm').draw();

// 5. Export to CSV manually
var csv = table.buttons.exportData({ columns: [0, 1, 2] });

// 6. Destroy and reinitialize
$('#myTable').DataTable().destroy();
$('#myTable').DataTable({ /* new options */ });

// 7. Custom filtering
$.fn.dataTable.ext.search.push(function(settings, data) {
    return parseFloat(data[3]) > 50; // Filter by column 3 > 50
});
table.draw();</code></pre>
            </div>
        </div>

    </div>
</div>

<script>
$(document).ready(function() {
    // Basic DataTable
    $('#basic-datatables').DataTable();
    
    // DataTable with Buttons (if buttons extension is loaded)
    if ($.fn.DataTable.Buttons) {
        $('#button-datatables').DataTable({
            dom: 'Bfrtip',
            buttons: ['copy', 'csv', 'excel', 'pdf', 'print']
        });
    } else {
        $('#button-datatables').DataTable();
    }
    
    // Custom DataTable
    $('#custom-datatables').DataTable({
        pageLength: 10,
        lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]],
        order: [[0, 'asc']],
        columnDefs: [
            { orderable: false, targets: -1 }
        ]
    });
});
</script>

