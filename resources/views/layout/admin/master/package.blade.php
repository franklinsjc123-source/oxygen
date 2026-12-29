@extends('layout.auth.master')
@section('contents')
  <script id="MathJax-script" async
          src="https://cdn.jsdelivr.net/npm/mathjax@3.0.1/es5/tex-mml-chtml.js">
  </script>

<!-- page-wrapper Start-->
@include('paritials.auth.topmenu')
<!-- Page Header Ends -->

<!-- Page Body Start-->
<div class="page-body-wrapper">
	
	<!-- Page Sidebar Start-->
	@include('paritials.auth.sidemenu')
	<!-- Page Sidebar Ends-->
	
	<!-- Right sidebar Start-->
	
	<!-- Right sidebar Ends-->
	

    
	<div class="page-body">
		
		<!-- Container-fluid starts-->
		<div class="container-fluid">
			<div class="page-header">
				<div class="row">
					<div class="col-12">
                        <ol class="breadcrumb" style="float: left !important; margin-bottom: 0; padding-left: 0;">
                            <li class="breadcrumb-item"><a href="{{ url('admin/dashboard') }}"><i data-feather="home"></i></a></li>
							<li class="breadcrumb-item active">Package </li>
                        </ol>
                    </div>
                </div>
            </div>
		</div>
		<!-- Container-fluid Ends-->
		
		<!-- Container-fluid starts-->
		<div class="container-fluid">
			<div class="row">
				<div class="col-sm-12">
					<div class="card">
<style>
/* Ensure breadcrumb is cleanly visible under top navbar on both desktop and mobile */
.page-wrapper .page-body-wrapper .page-body,
.page-wrapper .page-body-wrapper .page-sidebar ~ .page-body,
.page-wrapper .page-body-wrapper .page-sidebar.open ~ .page-body {
    margin-top: 60px !important;
    padding-top: 16px !important;
}
.page-wrapper .page-body-wrapper .page-header {
    margin-top: 0 !important;
    margin-bottom: 12px !important;
    padding-top: 0 !important;
    padding-bottom: 0 !important;
    border-bottom: none !important;
}
</style>
						
						<div class="card-body">
							
							<div id="toolbar" class="d-flex align-items-center">
								<a href="{{ route('package.export') }}" class="btn btn-success me-2" style="background-color: #28a745; border-color: #28a745; color: #fff;"><i class="fa fa-file-excel-o me-1"></i> Export Excel</a>
								<button type="button" class="btn btn-primary" data-bs-toggle="modal" data-original-title="test" data-bs-target="#exampleModal"><i class="fa fa-plus"></i>  Add Package</button>
							</div>
							
							<div class="btn-popup pull-right">
								
                            <div class="modal fade" id="exampleModal" tabindex="-1"  role="dialog" data-backdrop="static" aria-labelledby="exampleModalLabel" aria-hidden="true">
									<div class="modal-dialog modal-dialog-centered" role="document">
										<div class="modal-content">
											<div class="modal-header">
												<h5 class="modal-title f-w-600" id="exampleModalLabel">Add Package</h5>
												<button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
											</div>
											<div class="modal-body">
												<form class="" method="post" action="{{ route('package.store') }}" enctype="multipart/form-data">
													@csrf
													<div class="form">
                                                        
														<input type="hidden" name="status" value="1">
														<div class="row">
															<div class="col-md-6">
																<div class="form-group">
																	<label for="validationCustom01" class="mb-1">Pack</label>
																	<input class="form-control" id="" required="" name="name" type="text">
																</div>
															</div>
															<div class="col-md-6">
																<div class="form-group">
																	<label for="validationCustom01" class="mb-1">Price</label>
																	<input class="form-control" id="" required="" name="price" type="number" step="0.01" min="0" oninput="this.value=this.value.replace(/[^0-9.]/g,'')">
																</div>
															</div>
														</div>
                                                        <div class="row">
                                                            <div class="col-md-6">
                                                                <div class="form-group">
                                                                    <label for="validationCustom01" class="mb-1">Wallet </label>
                                                                    <input class="form-control" id="" required="" name="wallet" type="number" step="0.01" min="0" oninput="this.value=this.value.replace(/[^0-9.]/g,'')">
                                                                </div>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <div class="form-group">
                                                                    <label for="validationCustom01" class="mb-1">Validity</label>
                                                                    <input class="form-control" id="" required="" name="validity" type="number" min="0" oninput="this.value=this.value.replace(/[^0-9]/g,'')">
                                                                </div>
                                                            </div>
                                                        </div>
														<div class="row">
															<div class="col-md-6">
																<div class="form-group">
																	<label for="validationCustom01" class="mb-1">++ Days</label>
																	<input class="form-control" id="" required="" name="days" type="number" min="0" oninput="this.value=this.value.replace(/[^0-9]/g,'')">
																</div>
															</div>
															<div class="col-md-6">
																<div class="form-group">
																	<label for="validationCustom01" class="mb-1">Commission %</label>
																	<input class="form-control" id="" required="" name="commission" type="number" step="0.01" min="0" oninput="this.value=this.value.replace(/[^0-9.]/g,'')">
																</div>
															</div>
														</div>
														<div class="row">
															<div class="col-md-6">
																<div class="form-group">
																	<label for="validationCustom01" class="mb-1">Payment Gateway Commission %</label>
																	<input class="form-control" id="" name="payment_gateway_commission" type="number" step="0.01" value="2.5">
																</div>
															</div>
															<div class="col-md-6">
																<div class="form-group">
																	<label for="validationCustom01" class="mb-1">Delivery Charge (₹)</label>
																	<input class="form-control" id="" name="delivery_charge" type="number" step="0.01" value="0">
																</div>
															</div>
														</div>
														
														<div class="form-group">
															<label for="validationCustom01" class="mb-1">Description</label>
															<textarea class="ckeditor form-control" rows="3" id="description"  required="" name="description"></textarea>
											
														</div>
                                                       
														
													</div>
												
											</div>
											<div class="modal-footer">
                                                <a href="" onclick="return confirm('Are you sure, you want to Save it?')"> <button class="btn btn-primary" type="submit">Save</button></a>
												<button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button>
											</div>
										</form>
										</div>
									</div>
								</div>
							</div>
							{{-- update package --}}
							<div class="modal fade" id="exampleupdateModal" tabindex="-1"  role="dialog" data-backdrop="static" aria-labelledby="exampleModalLabel" aria-hidden="true">
								<div class="modal-dialog modal-dialog-centered" role="document">
									<div class="modal-content">
										<div class="modal-header">
											<h5 class="modal-title f-w-600" id="exampleupdateModalLabel">Update Package</h5>
											<button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
										</div>
										<div class="modal-body">
											 <form class="" method="post"  enctype="multipart/form-data"> 
												 @csrf 
												<div class="form">
													<input type="hidden" id=package_id name=package_id>
													<div class="row">
														<div class="col-md-6">														
													<div class="form-group">
														<label for="validationCustom01" class="mb-1">Pack</label>
														<input class="form-control" id="editname" required=""  name="editname" type="text">
													</div>
													</div><div class="col-md-6">	
													<div class="form-group">
														<label for="validationCustom01" class="mb-1">Status</label>
														<select class="custom-select w-100 form-control" name="editstatus" id="editstatus" required="">
															
															
															<option value="1">Active</option>
															<option value="0">Inactive</option>
															
														</select>
														
													</div>
													</div>
													</div>
													{{-- <div class="form-group">
															<label for="validationCustom02" class="mb-1"> Image :</label> --}}
															  {{-- <img src="assets/images/vendor/package" id ="editimage1" name ="editimage1" height="30px" width="30px" />   --}}
															{{-- <input class="form-control"  id="editimage1" name="editimage1" type="file" multiple accept="image/*.pdf" >
															<input class="form-control"  id="oldeditimage1" name="oldeditimage1" type="hidden" multiple accept="image/*.pdf">

														</div> --}}
													<div class="form-group">
														<label for="validationCustom01" class="mb-1">Price</label>
														<input class="form-control" id="editprice" required="" name="editprice" type="text">
													</div>


													<div class="row">
														<div class="col-md-6">														
													
														<div class="form-group">
														<label for="validationCustom01" class="mb-1">Validity</label>
														<input class="form-control" id="editvalidity" required="" name="editvalidity" type="text">
													</div>
													</div><div class="col-md-6">	
													<div class="form-group">
														<label for="validationCustom01" class="mb-1">++ Days</label>
														<input class="form-control" id="editdays" required=""  name="editdays" type="text">
													</div>
													</div>
													</div>
													<div class="form-group">
														<label for="validationCustom01" class="mb-1">Wallet </label>
														<input class="form-control" id="editwallet" required="" name="editwallet" type="text">
													</div>
													   <div class="form-group">
														<label for="validationCustom01" class="mb-1">Commission %</label>
														<input class="form-control" id="editcommission" required="" name="editcommission" type="text">
													</div>
													
													<div class="form-group">
														<label for="validationCustom01" class="mb-1">Description</label>
														<textarea class="ckeditor form-control" rows="3" id="editdescription"  required="" name="editdescription">
															
														</textarea>
														
													</div>
												   
													
												</div>
											
										</div>
										<div class="modal-footer">
											<button id="update_package" onclick="return confirm('Are you sure, you want to Update it?')"  class="btn btn-primary" type="submit">Update</button>
											<button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button>
										</div>
									 </form> 
									</div>
								</div>
							</div>
							{{-- end package --}}
							
							<div class="datatable-dashv1-list custom-datatable-overright">
								
								
								<table class="table" id="table"  data-click-to-select="true" data-show-columns="true" data-sort-name="name" data-sort-order="asc" data-mobile-responsive="true" data-toggle="table" data-sort="true" data-pagination="true" data-page-size="100" data-search="true"  data-show-refresh="false" data-key-events="true"  data-resizable="true" data-cookie="true"
								data-show-export="false" data-click-to-select="true" data-toolbar="#toolbar">
									
                               
                                    <thead>
										<tr>
											<th data-field="name" data-sortable="true">Name</th>
											{{-- <th>Image</th> --}}
											
                                            <th>Price</th>
											<th>Validity</th>
											
											<th>++ Days</th>
											<th>wallet</th>
											<th>Commission</th>
											{{-- <th>Description</th> --}}
											
											
											<th> Status</th>
											<th>Action</th>
										</tr>
									</thead>
                                    <tbody>
										@foreach ($package as $package)
										<tr>
											<td>{{ $package->name }}</td>
											{{-- <td>
												<div class="d-flex">
													<img src="{{ asset('assets/images/vendor/package') . '/' . $package->image }}"
														alt=""
														class="img-fluid img-40 me-2 blur-up lazyloaded">
												</div>
											</td>	 --}}
										
											<td>{{ $package->price }}</td>
											<td>{{ $package->validity }}</td>
											<td>{{ $package->days }}</td>
											<td>{{ $package->wallet }}</td>
											<td>{{ $package->commission }}</td>
											{{-- <td>{!! $package->description !!}</td> --}}
										
										
										
								<td>	


									<label class="switch">
										 <input type="checkbox" class="toggle-status" data-id="{{ $package->id }}" {{ $package->status == 1 ? 'checked' : '' }}>
										 <div class="slider round">
											 <span class="on">Active</span>
											 <span class="off">Inactive </span>                                                                
										 </div>
									 </label>


									{{-- <div>	
                         <label class="switch">
                          <input type="checkbox"  onclick="return confirm('Are you sure, you want to Change it?')" checked id="togBtn">
                            <div class="slider round"><!--ADDED HTML -->
                            <span class="off">Inactive </span>
                            <span class="on">Active</span><!--END--></div>
							</label>

							</div> --}}
                            
                            </td>
											<td>
												{{-- <span> 
													
											<a href="#" onclick="return confirm('Are you sure, you want to delete it?')" class="badge badge-warning px-2" data-toggle="tooltip" data-placement="top" title="" data-original-title="Delete"><i class="fa fa-trash"></i></a></span> --}}

											<span class="d-flex"> 
											<button type="button" class="edit_package btn btn-secondary mx-1" value="{{$package->id}}">
											<i class="fa fa-pencil"></i></button>
											{{-- <a href="{{ route('package.edit',$package->id) }}" class="badge badge-secondary px-2"  data-bs-toggle="modal" data-original-title="test" data-bs-target="#exampleupdateModal"data-original-title="Edit"><i class="fa fa-pencil"></i> </a> --}}
											@if (session()->get('log_type') == 'Admin')
												<form
												action="{{ route('package.destroy', $package->id) }}"
												method="post">
												@method('DELETE')
												@csrf
												<button type="submit" class="btn btn-warning mx-1" value="{{$package->id}}"><i
														class="fa fa-trash"></i>
												</button>
											</form>
											@endif
											</span>
										</td>
											


											
										</tr>
										

										@endforeach
										
										
										
									</tbody>
								</table>

                                  </div>
								
								
								
								
                                
								
						</div>
					</div>
				</div>
			</div>
		</div>
		<!-- Container-fluid Ends-->
		
	</div>
	
	<script src="https://cdn.ckeditor.com/4.25.1-lts/standard/ckeditor.js"></script>

<script>
    if (!CKEDITOR.instances.description) {
        CKEDITOR.replace('description');
    }
    if (!CKEDITOR.instances.editdescription) {
        CKEDITOR.replace('editdescription');
    }
</script>

<script>

$(document).on('click','.edit_package', function(e){
        var editroute1='';
        var htmlPlan='';
    e.preventDefault();
    var pack_id = $(this).val();
    //    console.log(pin_id);
    $('#exampleupdateModal').modal('show');
    $.ajax({
        //   data: $('').serialize(),
          url: "{{ url('admin/package') }}/"+pack_id+"/edit",          
          type: "get",
          dataType: 'json',
          success: function (response) {
              // console.log(response);
             //alert(response);
                if(response.status == 404)
                {
                // alert('test');
                $('successmessage').html('');
                $('successmessage').addClass('alert alert-danger');
                $('successmessage').text(response.message);
                }
                else{
                    $('#editname').val(response.packages.name);
                    //$('#editstatus').val(response.packages.status);
					var sts = response.packages.status;
					// alert(sts);
					if(sts == 1)
					{
						$('#editstatus').val(1);

					}
					else{
						$('#editstatus').val(0);
					}
		
					// var img= response.packages.image;
					// //alert(img);
					// // var path= $('#editimage1').attr('src');
					// // var mergeimage = path + img;
					// // $('#editimage1').val(mergeimage);
					// $('#oldeditimage1').val(img);
                    $('#editprice').val(response.packages.price);
                    $('#editvalidity').val(response.packages.validity);
                    $('#editdays').val(response.packages.days);
                    $('#editwallet').val(response.packages.wallet);
                    $('#editcommission').val(response.packages.commission);
                    var desc = response.packages.description || '';
                    $('#editdescription').val(desc);
                    if (CKEDITOR.instances.editdescription) {
                        CKEDITOR.instances.editdescription.setData(desc);
                    }
					$('#package_id').val(pack_id);
                    // var editroute_id = response.pincodee.route_id;
                    // //alert(editroute_id);
                    // var editzone_id = response.pincodee.zonal_id;
                    // //alert(editzone_id);
                    
                    // var editzonal = JSON.stringify(response.editzonal);
                    // var editzonal1 = JSON.parse(editzonal);
       
                }
     
                
         
            }
        
      });

    });
	</script>
	
	  <script>
		/*update*/
     $(document).on('click','#update_package', function(e){
        e.preventDefault();
    var updateid = $('#package_id').val();
     //alert(updateid);
	 var name = $('#editname').val();
    var status = $('#editstatus').val();
	// alert(status);
    var price = $('#editprice').val();
    var  validity = $('#editvalidity').val();
    var days = $('#editdays').val();
    var  wallet = $('#editwallet').val();
	var  commission = $('#editcommission').val();
	var description = CKEDITOR.instances.editdescription ? CKEDITOR.instances.editdescription.getData() : $('#editdescription').val();

    var url ="{{route('package.update', ":updateid")}}";
    url = url.replace(":updateid", updateid);
    $.ajax({

        //   data: $('').serialize(),
            //  url: "{{ url('admin/pincode1/update') }}/"+updatepin_id,
            
			// contentType: 'multipart/form-data',

            url:url,
          
          type: "PUT",
    //
	
	data: {	 		_token : `{{csrf_token()}}`,
           name:name,status:status,price:price,validity:validity,days:days,wallet:wallet,commission:commission,description:description
	},
         dataType: 'json',
          success: function (response) {
               $('#exampleupdateModal').modal('hide');
               location.reload();
           
            }
        
      });
    

    });
	</script>
	
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
.swal2-popup {
    font-size: 1.6rem !important;
}
</style>
<script>
$(document).ready(function() {
    // Status Toggle
    $(document).on('change', '.toggle-status', function() {
        var status = $(this).prop('checked') ? 1 : 0;
        var id = $(this).data('id');
        var checkbox = $(this);

        $.ajax({
            type: "POST",
            dataType: "json",
            url: "{{ route('package.changestatus') }}",
            data: {'status': status, 'id': id, '_token': '{{ csrf_token() }}'},
            success: function(data) {
                // Instantly changed
            },
            error: function() {
                checkbox.prop('checked', !status);
                Swal.fire('Error!', 'Something went wrong.', 'error');
            }
        });
    });

    // Delete Confirmation
    $(document).on('submit', 'form', function(e) {
        if($(this).find('input[name="_method"][value="DELETE"]').length > 0) {
            e.preventDefault();
            var form = this;
            Swal.fire({
                title: 'Are you sure?',
                text: "You want to delete this package! This cannot be undone.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        }
    });
});
</script>
@endpush
@endsection
