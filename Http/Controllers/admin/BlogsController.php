<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Models\BlogsModel;
use App\Traits\Common_trait;

class BlogsController extends Controller
{
    // use Common_trait;

    public function all_blogs_list()
    {
        $blogs_list = BlogsModel::all();
        return view('admin.blogs.index', compact('blogs_list'));
    }

    public function insert_blog(Request $request)
    {
        // dd($request->all());
        $formdata = $request->all();
        $file = $request->file('blog_icon');
        if ($request->file('blog_icon')) {

            $originalname = $request->file('blog_icon')->getClientOriginalName();
            $fileextension = $request->file('blog_icon')->extension();
            $blogfilename = rand(0, 99999) . '.' . $fileextension;
            $path = public_path('admin-assets/img/blog_img');
            $path = $request->file('blog_icon')->move($path, $blogfilename);
        }
        if ($request->blog_icon) {
            $blogs = BlogsModel::updateOrInsert(['id' => $request->ids], ['title' => $formdata['title'], 'content' => $formdata['content'],'blog_Type'=>$formdata['blog_type'],'image' => $blogfilename]);
        } else {
            $blogs = BlogsModel::updateOrInsert(['id' => $request->ids], ['title' => $formdata['title'], 'content' => $formdata['content'],'blog_Type'=>$formdata['blog_type']]);
        }

        if ($request->ids) {
            return back()->with('flash-success', 'You Have Successfully Edit Blog.');
        } else {
            return back()->with('flash-success', 'You Have Successfully Added New Blog.');
        }
    }

    public function delete_blog($id)
    {
        $data = BlogsModel::find($id)->delete();
        if ($data) {
            return back()->with('flash-success', 'You Have Successfully Deleted Blog.');
        } else {
            return back()->with('flash-error', 'something went wrong.');
        }
    }
}
