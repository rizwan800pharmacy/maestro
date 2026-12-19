<?php
namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CarRental;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RentalReturnPhotoController extends Controller {
 public function index(CarRental $rental) {
  return response()->json(['data'=>DB::table('rental_return_photos')->where('car_rental_id',$rental->id)->orderBy('id')->get(['public_id','mime','size','created_at'])]);
 }
 public function store(Request $request,CarRental $rental) {
  $data=$request->validate(['photo'=>['required','image','mimes:jpg,jpeg,png,webp','max:10240']]);
  $path=null;
  try {
   $result=DB::transaction(function()use($request,$rental,$data,&$path){
    $rental=CarRental::whereKey($rental->id)->lockForUpdate()->firstOrFail();
    if($rental->status!=='completed'||!$rental->returned_at) throw ValidationException::withMessages(['photo'=>'Record the vehicle return before uploading inspection photos.']);
    if(DB::table('rental_return_photos')->where('car_rental_id',$rental->id)->count()>=10) throw ValidationException::withMessages(['photo'=>'A return can have at most 10 photos.']);
    $file=$data['photo'];$path=$file->store('returns','rental_inspections');abort_unless($path,500,'Could not store inspection photo.');
    $id=(string)Str::ulid();
    DB::table('rental_return_photos')->insert(['public_id'=>$id,'car_rental_id'=>$rental->id,'path'=>$path,'mime'=>$file->getMimeType(),'size'=>$file->getSize(),'uploaded_by'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]);
    DB::table('audit_logs')->insert(['actor_id'=>$request->user()->id,'organization_id'=>$request->attributes->get('organization')->id,'action'=>'rental.return_photo.uploaded','resource_type'=>'car_rental','resource_id'=>$rental->public_id,'after'=>json_encode(['photo_id'=>$id]),'request_id'=>$request->header('X-Request-ID'),'ip_address'=>$request->ip(),'created_at'=>now()]);
    return ['public_id'=>$id,'mime'=>$file->getMimeType(),'size'=>$file->getSize()];
   });
  } catch(\Throwable $e) {if($path)Storage::disk('rental_inspections')->delete($path);throw $e;}
  return response()->json(['data'=>$result],201);
 }
 public function download(CarRental $rental,string $photo) {
  $item=DB::table('rental_return_photos')->where('car_rental_id',$rental->id)->where('public_id',$photo)->first();
  abort_unless($item && Storage::disk('rental_inspections')->exists($item->path),404);
  $extension=match($item->mime){'image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp',default=>'bin'};
  return Storage::disk('rental_inspections')->download($item->path,'inspection-'.$item->public_id.'.'.$extension,['Content-Type'=>'application/octet-stream','X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store']);
 }
}
