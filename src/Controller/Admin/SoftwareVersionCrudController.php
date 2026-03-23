<?php

namespace App\Controller\Admin;

use App\Entity\SoftwareVersion;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;

class SoftwareVersionCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return SoftwareVersion::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Software Version')
            ->setEntityLabelInPlural('Software Versions')
            ->setPageTitle(Crud::PAGE_INDEX, 'All Firmware Versions')
            ->setPageTitle(Crud::PAGE_NEW, 'Add New Firmware Version')
            ->setPageTitle(Crud::PAGE_EDIT, 'Edit Firmware Version')
            ->setDefaultSort(['name' => 'ASC', 'systemVersion' => 'ASC'])
            ->setSearchFields(['name', 'systemVersion', 'systemVersionAlt'])
            ->setPaginatorPageSize(25);
    }

    public function configureActions(Actions $actions): Actions
    {
        // Download button — generates fresh JSON from DB on every click
        $exportAction = Action::new('exportJson', 'Download softwareversions.json', 'fa fa-download')
            ->linkToUrl('/admin/export/softwareversions')
            ->addCssClass('btn btn-info')
            ->createAsGlobalAction();

        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $exportAction);
    }

    public function configureFields(string $pageName): iterable
    {
        // INDEX: only 3 essential columns so the table fits the screen
        if ($pageName === Crud::PAGE_INDEX) {
            yield TextField::new('name', 'Variant Name');
            yield TextField::new('systemVersion', 'Software Version');
            yield BooleanField::new('latest', 'Latest');
            return;
        }

        // DETAIL: full read-only view
        if ($pageName === Crud::PAGE_DETAIL) {
            yield IdField::new('id');
            yield TextField::new('name', 'Variant Name');
            yield TextField::new('systemVersion', 'Software Version');
            yield TextField::new('systemVersionAlt', 'Version (no leading v)');
            yield BooleanField::new('latest', 'Is Latest Version');
            yield UrlField::new('link', 'General Download Link')->setRequired(false);
            yield UrlField::new('st', 'ST Hardware Download Link')->setRequired(false);
            yield UrlField::new('gd', 'GD Hardware Download Link')->setRequired(false);
            return;
        }

        // NEW / EDIT: full form
        yield TextField::new('name', 'Variant Name')
            ->setHelp('The hardware variant name, e.g. "MMI Prime CIC" or "LCI MMI Prime CIC". LCI variants must start with "LCI".')
            ->setColumns(6);

        yield TextField::new('systemVersion', 'Software Version')
            ->setHelp('Full version string with the leading "v", e.g. "v3.3.7.mmipri.c". Saving auto-fills the alt field below.')
            ->setColumns(6);

        yield TextField::new('systemVersionAlt', 'Version (no leading v)')
            ->setHelp('Auto-filled from Software Version above. Used for customer matching. Only edit manually if needed.')
            ->setColumns(6);

        yield BooleanField::new('latest', 'Is Latest Version')
            ->setHelp('Check this if this is the most recent firmware for this variant. Customers on this version see "Your system is up to date!"')
            ->setColumns(6);

        yield UrlField::new('link', 'General Download Link')
            ->setHelp('Main Google Drive or download folder link for the update package.')
            ->setRequired(false)
            ->setColumns(12);

        yield UrlField::new('st', 'ST Hardware Download Link')
            ->setHelp('Download link for ST-chip hardware (CPAA_* pattern). Leave empty if not applicable.')
            ->setRequired(false)
            ->setColumns(12);

        yield UrlField::new('gd', 'GD Hardware Download Link')
            ->setHelp('Download link for GD-chip hardware (CPAA_G_* pattern). Leave empty if not applicable.')
            ->setRequired(false)
            ->setColumns(12);
    }
}
